<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Collection;

/**
 * A chat: the people in it, and the messages they have sent.
 *
 * Two shapes, one table. A direct conversation has exactly two participants and
 * no name — its title is whoever you are not. A group has a name and any number
 * of participants. Everything else about them is identical, which is why they
 * are not two models.
 *
 * Read state belongs to the pivot, not the message: in a group of six, one
 * read_at column on the message could only ever be true for one reader.
 */
class Conversation extends Model
{
    protected $fillable = [
        'name',
        'is_group',
        'course_id',
        'created_by',
        'last_message_at',
    ];

    protected $casts = [
        'is_group'        => 'boolean',
        'last_message_at' => 'datetime',
    ];

    public function participants()
    {
        return $this->belongsToMany(User::class)
            ->withPivot('last_read_at', 'pinned_at', 'archived_at', 'cleared_before_id')
            ->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class)->orderBy('id');
    }

    public function latestMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Access
    |--------------------------------------------------------------------------
    | Participation is the whole authorisation rule for a conversation: you can
    | read and post in the ones you are in, and nothing else. Who you are
    | allowed to START one with is a separate question, answered by
    | InboxService::recipientsFor().
    */

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->whereHas('participants', fn ($q) => $q->whereKey($userId));
    }

    public function includes(User|int $user): bool
    {
        $id = $user instanceof User ? $user->id : $user;

        // Uses the loaded relation when there is one, so a page that already
        // eager-loaded participants does not query again per conversation.
        return $this->relationLoaded('participants')
            ? $this->participants->contains('id', $id)
            : $this->participants()->whereKey($id)->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Presentation
    |--------------------------------------------------------------------------
    | A direct chat has no title of its own, so these all take the viewer.
    */

    /**
     * @return Collection<int, User>
     */
    public function otherParticipants(User $user): Collection
    {
        return $this->participants->reject(fn ($p) => $p->id === $user->id)->values();
    }

    public function titleFor(User $user): string
    {
        if ($this->is_group) {
            return $this->name ?: 'Group chat';
        }

        // A conversation with yourself should not happen, but a saved-messages
        // chat is better than a blank row if one ever does.
        return $this->otherParticipants($user)->first()?->name ?? 'You';
    }

    /**
     * The line under the title: who else is here, or the other person's role.
     */
    public function subtitleFor(User $user): string
    {
        $others = $this->otherParticipants($user);

        if (! $this->is_group) {
            return ucfirst($others->first()?->role ?? '');
        }

        $names = $others->pluck('name')->map(fn ($n) => static::shortName($n));
        $count = $names->count();

        return $count <= 3
            ? 'You, '.$names->implode(', ')
            : 'You, '.$names->take(2)->implode(', ')." and ".($count - 2)." others";
    }

    /**
     * The shortest useful form of a name for a crowded group subtitle.
     *
     * Not simply the first word: "Dr. Rashid" would come out as "Dr.", which
     * names nobody. An honorific takes the word after it.
     */
    public static function shortName(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        if ($words === []) {
            return $name;
        }

        $honorifics = ['dr', 'mr', 'mrs', 'ms', 'miss', 'prof', 'professor', 'sir', 'dato', 'pg', 'dk'];

        if (count($words) > 1 && in_array(mb_strtolower(rtrim($words[0], '.')), $honorifics, true)) {
            return $words[0].' '.$words[1];
        }

        return $words[0];
    }

    /**
     * Initials for the avatar — two letters from a name, or a group glyph.
     */
    public function initialsFor(User $user): string
    {
        $name = $this->titleFor($user);

        $initials = collect(preg_split('/\s+/', trim($name)))
            ->filter()
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        return $initials ?: '#';
    }

    /*
    |--------------------------------------------------------------------------
    | One participant's own view of the conversation
    |--------------------------------------------------------------------------
    | Read state, pin, archive and delete all live on the pivot, because all
    | four are statements about one person's list rather than about the
    | conversation. Everything below reads or writes that one row.
    */

    /**
     * This user's participation row, from the loaded relation when there is
     * one so a rendered list does not query once per conversation.
     */
    public function membershipFor(User $user): ?Pivot
    {
        return $this->relationLoaded('participants')
            ? $this->participants->firstWhere('id', $user->id)?->pivot
            : $this->participants()->whereKey($user->id)->first()?->pivot;
    }

    public function lastReadAtFor(User $user): ?string
    {
        return $this->membershipFor($user)?->last_read_at;
    }

    public function isPinnedFor(User $user): bool
    {
        return $this->membershipFor($user)?->pinned_at !== null;
    }

    public function isArchivedFor(User $user): bool
    {
        return $this->membershipFor($user)?->archived_at !== null;
    }

    /**
     * The messages this user may still see — everything after the point they
     * last cleared the chat, or all of them if they never have.
     */
    public function messagesVisibleTo(User $user): HasMany
    {
        $clearedBefore = $this->membershipFor($user)?->cleared_before_id;

        return $this->messages()
            ->when($clearedBefore, fn ($q) => $q->where('id', '>', $clearedBefore));
    }

    /**
     * Everything someone else sent since this user last looked. Scoped to what
     * they can see, so clearing a chat cannot leave a permanent unread badge
     * on messages that are no longer in it.
     */
    public function unreadCountFor(User $user): int
    {
        $lastRead = $this->lastReadAtFor($user);

        return $this->messagesVisibleTo($user)
            ->where('sender_id', '!=', $user->id)
            ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
            ->count();
    }

    public function markReadFor(User $user): void
    {
        $this->touchPivot($user, ['last_read_at' => now()]);
    }

    /**
     * @return bool  the new state
     */
    public function togglePinFor(User $user): bool
    {
        $pinned = $this->isPinnedFor($user);

        $this->touchPivot($user, ['pinned_at' => $pinned ? null : now()]);

        return ! $pinned;
    }

    /**
     * @return bool  the new state
     */
    public function toggleArchiveFor(User $user): bool
    {
        $archived = $this->isArchivedFor($user);

        $this->touchPivot($user, ['archived_at' => $archived ? null : now()]);

        return ! $archived;
    }

    /**
     * Hide this conversation and its history from one person.
     *
     * Pin and archive are reset along with it: a cleared chat that comes back
     * because someone replied should arrive in the main list where it will be
     * noticed, not silently back into Archived where it was last put.
     */
    public function clearFor(User $user): void
    {
        $this->touchPivot($user, [
            'cleared_before_id' => $this->messages()->max('id'),
            // Nothing is left to be unread.
            'last_read_at'      => now(),
            'pinned_at'         => null,
            'archived_at'       => null,
        ]);
    }

    /**
     * Leave a group for good.
     *
     * The only action here that is not just a view preference: the
     * participation row goes, so this person stops receiving the group's
     * messages entirely. Everything they already sent stays — a conversation
     * that silently rewrote its own history when someone left would be worse
     * than one with a departed author in it.
     *
     * One-way, because nothing in the app can add a member to an existing
     * group. The screen says so before asking for confirmation.
     *
     * An emptied group is left in place rather than deleted. Nobody can reach
     * it again, but quietly destroying a conversation and its attachments as a
     * side effect of someone tidying their list is not this method's call to
     * make.
     */
    public function leaveFor(User $user): void
    {
        $this->participants()->detach($user->id);

        $this->unsetRelation('participants');
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function touchPivot(User $user, array $values): void
    {
        $this->participants()->updateExistingPivot($user->id, $values);

        // The loaded relation still holds the old pivot, and every reader
        // above prefers it when it is there.
        $this->unsetRelation('participants');
    }
}
