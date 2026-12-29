<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicStaffResource extends JsonResource
{
    public static function normalizeAvatar(?string $avatar): ?string
    {
        if (! is_string($avatar) || trim($avatar) === '') {
            return null;
        }

        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
            return $avatar;
        }

        return asset('storage/'.ltrim($avatar, '/'));
    }

    /**
     * Transform the resource into a safe public staff projection (no email or internal flags).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role,
            'specialization' => $this->specialization,
            'avatar' => self::normalizeAvatar($this->avatar),
            'schedules' => DoctorScheduleResource::collection($this->whenLoaded('schedules')),
        ];
    }
}
