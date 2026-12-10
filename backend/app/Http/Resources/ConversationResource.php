<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'doctor_id' => $this->doctor_id,
            'subject' => $this->subject,
            'status' => $this->status,
            'last_message_at' => $this->last_message_at?->toISOString(),
            'unread_count' => $this->when(
                $this->unread_messages_count !== null,
                fn () => (int) $this->unread_messages_count,
            ),
            'owner' => new OwnerResource($this->whenLoaded('owner')),
            'doctor' => $this->whenLoaded('doctor', function () use ($request) {
                if ($this->doctor === null) {
                    return null;
                }

                return $request->user()?->isCustomer()
                    ? new PublicStaffResource($this->doctor)
                    : new UserResource($this->doctor);
            }),
            'latest_message' => $this->whenLoaded('latestMessage', function () {
                return $this->latestMessage !== null ? new MessageResource($this->latestMessage) : null;
            }),
            'messages' => MessageResource::collection($this->whenLoaded('messages')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
