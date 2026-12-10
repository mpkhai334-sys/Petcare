<?php

namespace App\Events;

use App\Models\Conversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public Conversation $conversation,
        public string $action,
        public ?int $previousDoctorId = null,
    ) {
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('conversations.' . $this->conversation->id),
            new PrivateChannel('clinic.conversations'),
        ];

        if ($this->conversation->doctor_id !== null) {
            $channels[] = new PrivateChannel('doctors.' . $this->conversation->doctor_id . '.conversations');
        } else {
            $channels[] = new PrivateChannel('clinic.conversations.unassigned');
        }

        if ($this->previousDoctorId !== null && $this->previousDoctorId !== (int) $this->conversation->doctor_id) {
            $channels[] = new PrivateChannel('doctors.' . $this->previousDoctorId . '.conversations');
        } elseif ($this->action === 'doctor_assigned' && $this->previousDoctorId === null && $this->conversation->doctor_id !== null) {
            $channels[] = new PrivateChannel('clinic.conversations.unassigned');
        }

        if ($this->conversation->owner_id !== null) {
            $channels[] = new PrivateChannel('owners.' . $this->conversation->owner_id . '.conversations');
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'conversation.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'action'       => $this->action,
            'conversation' => [
                'id'              => $this->conversation->id,
                'owner_id'        => $this->conversation->owner_id,
                'doctor_id'       => $this->conversation->doctor_id,
                'subject'         => $this->conversation->subject,
                'status'          => $this->conversation->status,
                'last_message_at' => $this->conversation->last_message_at?->toISOString(),
                'updated_at'      => $this->conversation->updated_at?->toISOString(),
            ],
        ];
    }
}
