<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isCustomer = (bool) $request->user()?->isCustomer();

        return [
            'id' => $this->id,
            'code' => $this->code,
            'booking_date' => $this->booking_date?->format('Y-m-d'),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'price' => $this->price !== null ? (float) $this->price : null,
            'status' => $this->status,
            'complaint' => $this->complaint,
            'notes' => $this->when(! $isCustomer, $this->notes),
            'pet' => $this->whenLoaded('pet', fn () => [
                'id' => $this->pet->id,
                'name' => $this->pet->name,
                'species' => $this->pet->species,
                'breed' => $this->pet->breed,
                'gender' => $this->pet->gender,
                'weight' => $this->pet->weight !== null ? (float) $this->pet->weight : null,
            ]),
            'owner' => $this->whenLoaded('owner', fn () => [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
                'phone' => $this->owner->phone,
                'email' => $this->owner->email,
                'address' => $this->owner->address,
            ]),
            'service' => $this->whenLoaded('service', fn () => [
                'id' => $this->service->id,
                'name' => $this->service->name,
                'category' => $this->service->category,
                'price' => (float) $this->service->price,
                'duration_minutes' => (int) $this->service->duration_minutes,
            ]),
            'doctor' => $this->whenLoaded('doctor', fn () => $isCustomer
                ? [
                    'id' => $this->doctor->id,
                    'name' => $this->doctor->name,
                    'specialization' => $this->doctor->specialization,
                    'avatar' => PublicStaffResource::normalizeAvatar($this->doctor->avatar),
                ]
                : [
                    'id' => $this->doctor->id,
                    'name' => $this->doctor->name,
                    'email' => $this->doctor->email,
                    'specialization' => $this->doctor->specialization,
                ]),
            'created_by' => $this->whenLoaded('createdBy', fn () => [
                'id' => $this->createdBy->id,
                'name' => $this->createdBy->name,
                'role' => $this->createdBy->role,
            ]),
            'reservation' => $this->whenLoaded('reservation', fn () => $this->reservation ? [
                'id' => $this->reservation->id,
                'room_id' => $this->reservation->room_id,
                'start_at' => $this->reservation->start_at?->toISOString(),
                'end_at' => $this->reservation->end_at?->toISOString(),
                'status' => $this->reservation->status,
                'room' => $this->when(
                    $this->reservation->relationLoaded('room'),
                    fn () => $this->reservation->room ? [
                        'id' => $this->reservation->room->id,
                        'name' => $this->reservation->room->name,
                        'type' => $this->reservation->room->type,
                    ] : null,
                ),
            ] : null),
            'medical_record' => $this->whenLoaded('medicalRecord', fn () => $this->medicalRecord ? [
                'id' => $this->medicalRecord->id,
                'diagnosis' => $this->medicalRecord->diagnosis,
                'follow_up_date' => $this->medicalRecord->follow_up_date?->format('Y-m-d'),
                'created_at' => $this->medicalRecord->created_at?->toISOString(),
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
