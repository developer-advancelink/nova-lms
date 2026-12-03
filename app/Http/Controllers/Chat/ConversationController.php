<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\StartConversationRequest;
use App\Models\Conversation;
use App\Services\InboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Starting a chat, and the three things you can do to one from the list.
 *
 * Pin, archive and delete are all per participant and all write to the same
 * pivot row, so none of them can affect what anyone else sees. Deleting in
 * particular only clears your own copy: see the migration that added
 * cleared_before_id for why it is not a real delete.
 */
class ConversationController extends Controller
{
    public function __construct(private InboxService $inbox)
    {
    }

    public function store(StartConversationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $conversation = $data['type'] === 'group'
            ? $this->inbox->startGroup(
                $user,
                $data['name'],
                array_map('intval', $data['participants']),
                $data['course_id'] ?? null
            )
            // Direct chats are deduplicated: messaging someone you already have
            // a chat with opens it rather than starting a second one.
            : $this->inbox->findOrStartDirect(
                $user,
                (int) $data['recipient_id'],
                $data['course_id'] ?? null
            );

        return redirect()->to($user->inboxPath().'?c='.$conversation->id);
    }

    public function pin(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $this->member($request, $conversation);

        $pinned = $conversation->togglePinFor($user);

        return back()->with('success', $pinned ? __('Chat pinned.') : __('Chat unpinned.'));
    }

    public function archive(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $this->member($request, $conversation);

        $archived = $conversation->toggleArchiveFor($user);

        return back()->with('success', $archived ? __('Chat archived.') : __('Chat moved back to your chats.'));
    }

    /**
     * Clears the conversation from this person's list. The other participants
     * keep theirs, and a later message brings it back holding only what is new.
     */
    public function destroy(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $this->member($request, $conversation);

        $conversation->clearFor($user);

        // Back to the list, not to ?c= — the chat that was open is now gone.
        return redirect()->to($user->inboxPath())->with('success', __('Chat deleted from your list.'));
    }

    /**
     * Leaving a group is the one action that is not just a view preference:
     * it ends membership, so the messages stop arriving.
     */
    public function leave(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $this->member($request, $conversation);

        // There is no such thing as leaving a direct chat — that is delete,
        // which has its own endpoint.
        abort_unless($conversation->is_group, 404);

        $name = $conversation->titleFor($user);

        $conversation->leaveFor($user);

        return redirect()->to($user->inboxPath())->with('success', __('You left :name.', ['name' => $name]));
    }

    /**
     * Being in the conversation is the whole rule, and a 404 rather than a 403
     * so probing ids tells you nothing about what exists.
     */
    private function member(Request $request, Conversation $conversation): \App\Models\User
    {
        $user = $request->user();

        abort_unless($conversation->includes($user), 404);

        return $user;
    }
}
