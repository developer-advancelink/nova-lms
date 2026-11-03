<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One chat message: who sent it, into which conversation, and optionally a file.
 *
 * It used to carry receiver_id, subject, parent_id and read_at — the email
 * model. All four moved: the recipients are the conversation's participants,
 * the subject was never used as one, replies are just the next message, and
 * read state is per participant on the conversation_user pivot.
 */
class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender_id',
        'body',
        'attachment_path',
        'attachment_name',
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function hasAttachment(): bool
    {
        return $this->attachment_path !== null;
    }

    /**
     * Lowercase extension of the original upload, for the format badge. Taken
     * from the name the sender's file had, not from the stored path, so it
     * survives however the file is stored.
     */
    public function attachmentExtension(): ?string
    {
        if (! $this->attachment_name) {
            return null;
        }

        $ext = strtolower(pathinfo($this->attachment_name, PATHINFO_EXTENSION));

        return $ext === '' ? null : $ext;
    }

    public function attachmentFormat(): ?string
    {
        $ext = $this->attachmentExtension();

        return $ext === null ? null : strtoupper($ext);
    }

    /**
     * True for the formats a browser can show inline, which is what decides
     * whether a bubble renders a thumbnail or a file row.
     */
    public function attachmentIsImage(): bool
    {
        return in_array($this->attachmentExtension(), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }

    /**
     * The one shape a bubble is rendered from.
     *
     * The chat renders its messages client-side: the page embeds this for the
     * open conversation, sending appends it, and polling appends it. Having a
     * single payload is what keeps those three paths from drifting into three
     * slightly different bubbles.
     *
     * `isOwn` depends on who is looking, which is why this takes the viewer.
     *
     * @return array<string, mixed>
     */
    public function toChatArray(User $viewer): array
    {
        return [
            'id'             => $this->id,
            'body'           => $this->body,
            'senderId'       => $this->sender_id,
            'senderName'     => $this->sender?->name ?? 'Unknown',
            'senderInitials' => mb_strtoupper(mb_substr($this->sender?->name ?? '?', 0, 2)),
            'isOwn'          => $this->sender_id === $viewer->id,
            'time'           => $this->created_at?->format('g:i A'),
            'day'            => $this->created_at?->format('D, d M Y'),
            'attachment'     => $this->hasAttachment() ? [
                'url'     => route('chat.attachments.show', $this),
                'name'    => $this->attachment_name,
                'format'  => $this->attachmentFormat(),
                'isImage' => $this->attachmentIsImage(),
            ] : null,
        ];
    }
}
