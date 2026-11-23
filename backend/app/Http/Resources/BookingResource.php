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
        return [
            'id'           => $this->id,
            'code'         => $this->code,
            'booking_date' => $this->booking_date?->format('Y-m-d'),
            'start_time'   => $this->start_time,
            'end_time'     => $this->end_time,
            'status'       => $this->status,
            'complaint'    => $this->complaint,
            'notes'        => $this->notes,
            'pet'          => $this->whenLoaded('pet', fn () => [
                'id'      => $this->pet->id,
                'name'    => $this->pet->name,
                'species' => $this->pet->species,
                'breed'   => $this->pet->breed,
                'gender'  => $this->pet->gender,
                'weight'  => $this->pet->weight,
            ]),
            'owner'        => $this->whenLoaded('owner', fn () => [
                'id'      => $this->owner->id,
                'name'    => $this->owner->name,
                'phone'   => $this->owner->phone,
                'email'   => $this->owner->email,
                'address' => $this->owner->address,
            ]),
            'service'      => $this->whenLoaded('service', fn () => [
                'id'               => $this->service->id,
                'name'             => $this->service->name,
                'category'         => $this->service->category,
                'price'            => (float) $this->service->price,
                'duration_minutes' => (int) $this->service->duration_minutes,
            ]),
            'doctor'       => $this->whenLoaded('doctor', fn () => [
                'id'             => $this->doctor->id,
                'name'           => $this->doctor->name,
                'email'          => $this->doctor->email,
                'specialization' => $this->doctor->specialization,
            ]),
            'created_by'   => $this->whenLoaded('createdBy', fn () => [
                'id'   => $this->createdBy->id,
                'name' => $this->createdBy->name,
                'role' => $this->createdBy->role,
            ]),
            'created_at'   => $this->created_at?->toISOString(),
            'updated_at'   => $this->updated_at?->toISOString(),
        ];
    }
}
