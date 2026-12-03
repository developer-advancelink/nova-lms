<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The chat screen's reads and writes.
 *
 * Two different questions live here and are easy to conflate:
 *
 *   - Who may I OPEN?  Conversation::scopeForUser() — the ones I am in. That is
 *     the only access rule for reading or posting.
 *   - Who may I START one with?  recipientsFor() — derived from the modules I
 *     can see, so it is department-scoped by construction.
 *
 * recipientsFor() is the single source of truth for the second: the screen
 * renders it and StartConversationRequest validates against it. Keeping those
 * in one place is what stops the picker and the validation drifting apart.
 */
class InboxService
{
    public function __construct(private CourseDirectory $courses)
    {
    }

    /*
    |--------------------------------------------------------------------------
    | Reading
    |--------------------------------------------------------------------------
    */

    /**
     * The conversation list: pinned first, then most recently active.
     *
     * Joined to this user's own participation row rather than filtered with
     * whereHas, because pin and delete live on that row and the ordering needs
     * to read it. Archived chats come back too — they are a tab on the same
     * list, not a different query.
     *
     * @return Collection<int, Conversation>
     */
    public function conversationsFor(User $user): Collection
    {
        return Conversation::query()
            ->join('conversation_user as me', function ($join) use ($user) {
                $join->on('me.conversation_id', '=', 'conversations.id')
                    ->where('me.user_id', '=', $user->id);
            })
            ->select('conversations.*')
            // Deleted for this person, and nothing new since: stays gone. One
            // later message brings it back carrying only what is new.
            ->where(function ($q) {
                $q->whereNull('me.cleared_before_id')
                    ->orWhereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('messages')
                            ->whereColumn('messages.conversation_id', 'conversations.id')
                            ->whereColumn('messages.id', '>', 'me.cleared_before_id');
                    });
            })
            ->with(['participants', 'latestMessage.sender', 'course'])
            // "is null" is 0 for a pinned row and 1 otherwise, so ascending
            // puts the pinned ones on top.
            ->orderByRaw('me.pinned_at is null')
            ->orderByRaw('me.pinned_at desc')
            // Conversations with no messages yet sort by when they were made,
            // so a group someone just created does not fall to the bottom.
            ->orderByRaw('coalesce(conversations.last_message_at, conversations.created_at) desc')
            ->get();
    }

    /**
     * Unread counts for a whole list in one query, rather than one per row.
     *
     * @param  Collection<int, Conversation>  $conversations
     * @return array<int, int>  conversation id => unread count
     */
    public function unreadCounts(User $user, Collection $conversations): array
    {
        $ids = $conversations->pluck('id');

        if ($ids->isEmpty()) {
            return [];
        }

        return $this->unreadMessages($user)
            ->whereIn('messages.conversation_id', $ids)
            ->groupBy('messages.conversation_id')
            ->selectRaw('messages.conversation_id as conversation_id, count(*) as total')
            ->pluck('total', 'conversation_id')
            ->all();
    }

    /**
     * Everything unread, across every chat this person is in.
     *
     * What the sidebar's Chats badge counts, on every screen rather than only
     * on the inbox. Archived chats are in it: archiving tidies the list, it
     * does not mark anything read, and a badge that skipped them would be
     * pointing at a screen the person has already decided to put away.
     */
    public function unreadTotal(User $user): int
    {
        return $this->unreadMessages($user)->count();
    }

    /**
     * Every message this person has not read, left as a query to count or
     * group as the caller needs.
     *
     * Shared on purpose. The badge in the rail and the badges on the rows are
     * the same claim at two scales, so they are the same rules in one place:
     * your own messages are never unread, and messages you cleared away are
     * gone rather than waiting.
     */
    private function unreadMessages(User $user): QueryBuilder
    {
        return DB::table('messages')
            ->join('conversation_user', function ($join) use ($user) {
                $join->on('conversation_user.conversation_id', '=', 'messages.conversation_id')
                    ->where('conversation_user.user_id', '=', $user->id);
            })
            ->where('messages.sender_id', '!=', $user->id)
            ->where(function ($q) {
                $q->whereNull('conversation_user.last_read_at')
                    ->orWhereColumn('messages.created_at', '>', 'conversation_user.last_read_at');
            })
            ->where(function ($q) {
                $q->whereNull('conversation_user.cleared_before_id')
                    ->orWhereColumn('messages.id', '>', 'conversation_user.cleared_before_id');
            });
    }

    /**
     * Open a conversation and mark it read. Returns null when the id is not one
     * of this user's, so a hand-typed ?c= shows the empty state rather than
     * someone else's chat.
     */
    public function openFor(User $user, int|string|null $conversationId): ?Conversation
    {
        if ($conversationId === null || $conversationId === '') {
            return null;
        }

        $conversation = Conversation::forUser($user->id)
            ->with(['participants', 'course'])
            ->find($conversationId);

        if (! $conversation) {
            return null;
        }

        // Loaded through messagesVisibleTo rather than eager loaded, so a
        // conversation someone deleted and then received a reply in opens
        // showing the reply alone, not the history they cleared.
        $conversation->setRelation(
            'messages',
            $conversation->messagesVisibleTo($user)->with('sender')->get()
        );

        $conversation->markReadFor($user);

        return $conversation;
    }

    /**
     * Messages posted since the client last saw one — what the open chat polls
     * for, so a reply appears without a reload.
     *
     * @return Collection<int, Message>
     */
    public function messagesAfter(Conversation $conversation, User $user, int $afterId): Collection
    {
        return $conversation->messagesVisibleTo($user)
            ->where('id', '>', $afterId)
            ->with('sender')
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | Who you may start a chat with
    |--------------------------------------------------------------------------
    */

    /**
     * Everyone this user may start a conversation with — or be added to a group
     * alongside.
     *
     * Derived entirely from the modules CourseDirectory says they can see, so
     * it inherits department isolation: a user with no visible modules can
     * message nobody, and nobody outside their department is ever in the list.
     *
     * Students may reach their classmates as well as their lecturers. That is
     * wider than the old inbox, which was lecturers only, and it is what makes
     * a group chat worth having — a module group of lecturers only is not a
     * study group. It stays inside the same module boundary either way.
     *
     * @return Collection<int, User>
     */
    public function recipientsFor(User $user): Collection
    {
        $courseIds = $this->courses->visibleIds($user);

        if ($courseIds->isEmpty()) {
            return collect();
        }

        $classmates = fn ($query) => $query
            ->where('role', 'student')
            ->whereHas('enrollments', fn ($q) => $q->whereIn('course_id', $courseIds));

        if ($user->isLecturer()) {
            return User::where($classmates)
                ->whereKeyNot($user->id)
                ->orderBy('name')
                ->get();
        }

        // A student sees the lecturers teaching their modules and the
        // classmates enrolled in them. The two halves are grouped so the OR
        // cannot escape the "not me" filter composed after it.
        $lecturerIds = $this->courses->visibleLecturerIds($user);

        return User::where(fn ($q) => $q->where($classmates)->orWhereIn('id', $lecturerIds))
            ->whereKeyNot($user->id)
            ->orderByRaw(User::roleOrderSql())
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, int>
     */
    public function allowedRecipientIds(User $user): array
    {
        return $this->recipientsFor($user)->pluck('id')->all();
    }

    /*
    |--------------------------------------------------------------------------
    | Writing
    |--------------------------------------------------------------------------
    */

    /**
     * The direct conversation between two people, created the first time.
     *
     * Deliberately idempotent: messaging someone you have already messaged must
     * continue that chat, not open a second one beside it. The old inbox made a
     * new thread per subject, which is how one pair of people ended up with
     * three separate conversations.
     */
    public function findOrStartDirect(User $user, int $otherId, ?int $courseId = null): Conversation
    {
        $existing = Conversation::forUser($user->id)
            ->where('is_group', false)
            ->whereHas('participants', fn ($q) => $q->whereKey($otherId))
            ->first();

        if ($existing) {
            return $existing->load(['participants', 'messages.sender', 'course']);
        }

        $conversation = Conversation::create([
            'name'       => null,
            'is_group'   => false,
            'course_id'  => $courseId,
            'created_by' => $user->id,
        ]);

        $conversation->participants()->attach([
            $user->id  => ['last_read_at' => now()],
            $otherId   => ['last_read_at' => null],
        ]);

        return $conversation->load(['participants', 'messages.sender', 'course']);
    }

    /**
     * @param  array<int, int>  $participantIds  everyone besides the creator
     */
    public function startGroup(User $user, string $name, array $participantIds, ?int $courseId = null): Conversation
    {
        $conversation = Conversation::create([
            'name'       => $name,
            'is_group'   => true,
            'course_id'  => $courseId,
            'created_by' => $user->id,
        ]);

        $attach = [$user->id => ['last_read_at' => now()]];

        foreach (array_unique($participantIds) as $id) {
            if ((int) $id !== $user->id) {
                $attach[(int) $id] = ['last_read_at' => null];
            }
        }

        $conversation->participants()->attach($attach);

        return $conversation->load(['participants', 'messages.sender', 'course']);
    }

    /**
     * Post into a conversation. The caller must already have established that
     * the sender is in it: Conversation::includes() is the check, and the
     * controllers run it against the bound model before calling this.
     */
    public function send(User $user, Conversation $conversation, ?string $body, ?UploadedFile $file = null): Message
    {
        $attachmentPath = null;
        $attachmentName = null;

        if ($file) {
            // The 'chat' disk is private — nothing serves it but
            // Chat\AttachmentController, which checks membership first.
            // Stored under a random name and handed back under the name it
            // arrived with, the same as course materials.
            $attachmentPath = $file->store('attachments', 'chat');
            $attachmentName = $file->getClientOriginalName();
        }

        $message = $conversation->messages()->create([
            'sender_id'       => $user->id,
            'body'            => $body !== null ? trim($body) : '',
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
        ]);

        $conversation->forceFill(['last_message_at' => $message->created_at])->save();

        // Sending counts as reading: otherwise your own message comes back as
        // an unread one on the next page load.
        $conversation->markReadFor($user);

        return $message->load('sender');
    }
}
