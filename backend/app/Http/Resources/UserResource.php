<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'owner_id' => $this->when($this->role === 'customer', fn () => $this->ownerProfile?->id),
            'specialization' => $this->specialization,
            'avatar' => $this->avatar
                ? ((str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://'))
                    ? $this->avatar
                    : asset('storage/'.ltrim($this->avatar, '/')))
                : null,
            'is_active' => (bool) $this->is_active,
            'is_demo' => $this->isDemoAccount(),
            'is_email_verified' => $this->hasVerifiedEmail(),
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'schedules' => DoctorScheduleResource::collection($this->whenLoaded('schedules')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
