<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Support\DownloadName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a chat attachment back under the name it was sent with.
 *
 * Same reasoning as course materials, taken one step further: these live on a
 * disk nothing else serves, so this controller is not merely the nice way to
 * reach a chat attachment, it is the only way. A private conversation's files
 * are as private as the conversation.
 */
class AttachmentController extends Controller
{
    public function show(Request $request, Message $message): StreamedResponse
    {
        abort_unless($message->hasAttachment(), 404);

        // Being in the conversation is the whole rule — the same one that
        // governs reading the message this file hangs off.
        abort_unless($message->conversation?->includes($request->user()), 404);

        abort_unless(Storage::disk('chat')->exists($message->attachment_path), 404);

        return Storage::disk('chat')->download(
            $message->attachment_path,
            DownloadName::safe($message->attachment_name, $message->attachmentExtension(), 'attachment')
        );
    }
}
