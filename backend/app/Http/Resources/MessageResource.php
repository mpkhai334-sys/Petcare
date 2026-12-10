<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public static function resolveAttachmentUrl(
        ?string $path,
        ?int $conversationId = null,
        ?int $messageId = null,
        bool $forOwner = false,
    ): ?string {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if ($conversationId !== null && $messageId !== null) {
            return route($forOwner ? 'portal.conversations.messages.attachment' : 'conversations.messages.attachment', [
                'conversation' => $conversationId,
                'message' => $messageId,
            ]);
        }

        return null;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'conversation_id' => $this->conversation_id,
            'sender_type' => $this->sender_type,
            'sender_id' => $this->sender_id,
            'sender' => $this->whenLoaded('sender', function () use ($request) {
                if ($this->sender_type !== 'staff' || $this->sender === null) {
                    return null;
                }

                return $request->user()?->isCustomer()
                    ? new PublicStaffResource($this->sender)
                    : new UserResource($this->sender);
            }),
            'body' => $this->body,
            'attachment_url' => self::resolveAttachmentUrl(
                $this->attachment_path,
                $this->conversation_id,
                $this->id,
                (bool) $request->user()?->isCustomer(),
            ),
            'read_at' => $this->read_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
