<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\InboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Sending, editing, deleting and polling messages.
 *
 * Two different access rules apply, and they are not interchangeable:
 *
 *   - posting and reading require being IN the conversation
 *   - editing and deleting require having SENT the message
 *
 * Both fail as 404 rather than 403, so probing ids tells you nothing about
 * what exists.
 */
class MessageController extends Controller
{
    public function __construct(private InboxService $inbox)
    {
    }

    public function store(SendMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        abort_unless($conversation->includes($user), 404);

        $message = $this->inbox->send(
            $user,
            $conversation,
            $request->input('body'),
            $request->file('file')
        );

        return response()->json(['message' => $message->toChatArray($user)], 201);
    }

    /**
     * Everything posted since the client's last message id. The open chat polls
     * this so a reply arrives without a reload; there is no websocket here, and
     * a short poll on one small query is a fair trade for not adding one.
     */
    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        abort_unless($conversation->includes($user), 404);

        $messages = $this->inbox->messagesAfter($conversation, $user, (int) $request->query('after', 0));

        // Polling means the chat is on screen, so anything it returns has been
        // seen. Without this the unread badge would never clear while reading.
        if ($messages->isNotEmpty()) {
            $conversation->markReadFor($user);
        }

        return response()->json([
            'messages' => $messages->map(fn (Message $m) => $m->toChatArray($user))->all(),
        ]);
    }

    public function update(Request $request, Message $message): JsonResponse
    {
        $this->assertSentBy($request, $message);

        $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $message->update(['body' => trim($request->input('body'))]);

        return response()->json(['success' => true, 'body' => $message->body]);
    }

    public function destroy(Request $request, Message $message): JsonResponse
    {
        $this->assertSentBy($request, $message);

        // The file goes with the message; nothing else references it.
        if ($message->hasAttachment()) {
            Storage::disk('chat')->delete($message->attachment_path);
        }

        $message->delete();

        return response()->json(['success' => true]);
    }

    /**
     * You may only edit or delete what you sent — being in the conversation is
     * not enough.
     */
    private function assertSentBy(Request $request, Message $message): void
    {
        abort_unless($message->sender_id === $request->user()->id, 404);
    }
}
