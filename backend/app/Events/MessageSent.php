<?php

namespace App\Events;

use App\Http\Resources\MessageResource;
use App\Models\Message;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public Message $message)
    {
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('conversations.' . $this->message->conversation_id),
            new PrivateChannel('clinic.conversations'),
        ];

        $doctorId = $this->message->conversation?->doctor_id;

        if ($doctorId !== null) {
            $channels[] = new PrivateChannel('doctors.' . $doctorId . '.conversations');
        } else {
            $channels[] = new PrivateChannel('clinic.conversations.unassigned');
        }

        $ownerId = $this->message->conversation?->owner_id;
        if ($ownerId !== null) {
            $channels[] = new PrivateChannel('owners.' . $ownerId . '.conversations');
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $sender = ($this->message->sender_type === 'staff'
            && $this->message->relationLoaded('sender')
            && $this->message->sender !== null)
            ? [
                'id'   => $this->message->sender->id,
                'name' => $this->message->sender->name,
                'role' => $this->message->sender->role,
            ]
            : null;

        return [
            'conversation_id' => $this->message->conversation_id,
            'last_message_at' => $this->message->conversation?->last_message_at?->toISOString()
                ?? $this->message->created_at?->toISOString(),
            'message'         => [
                'id'              => $this->message->id,
                'conversation_id' => $this->message->conversation_id,
                'sender_type'     => $this->message->sender_type,
                'sender_id'       => $this->message->sender_id,
                'sender'          => $sender,
                'body'            => $this->message->body,
                'attachment_url'        => MessageResource::resolveAttachmentUrl(
                    $this->message->attachment_path,
                    $this->message->conversation_id,
                    $this->message->id,
                ),
                'portal_attachment_url' => MessageResource::resolveAttachmentUrl(
                    $this->message->attachment_path,
                    $this->message->conversation_id,
                    $this->message->id,
                    true,
                ),
                'read_at'         => $this->message->read_at?->toISOString(),
                'created_at'      => $this->message->created_at?->toISOString(),
            ],
        ];
    }
}
