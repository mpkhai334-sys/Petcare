<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'booking_id' => $this->booking_id,
            'room_id'    => $this->room_id,
            'start_at'   => $this->start_at?->toISOString(),
            'end_at'     => $this->end_at?->toISOString(),
            'status'     => $this->status,
            'notes'      => $this->notes,
            'room'       => new RoomResource($this->whenLoaded('room')),
            'booking'    => $this->whenLoaded('booking', function () {
                if ($this->booking === null) {
                    return null;
                }

                return [
                    'id'           => $this->booking->id,
                    'code'         => $this->booking->code,
                    'booking_date' => $this->booking->booking_date?->format('Y-m-d'),
                    'start_time'   => $this->booking->start_time,
                    'end_time'     => $this->booking->end_time,
                    'status'       => $this->booking->status,
                    'complaint'    => $this->booking->complaint,
                    'pet'          => $this->when(
                        $this->booking->relationLoaded('pet'),
                        fn () => $this->booking->pet ? new PetResource($this->booking->pet) : null,
                    ),
                    'owner'        => $this->when(
                        $this->booking->relationLoaded('owner'),
                        fn () => $this->booking->owner ? new OwnerResource($this->booking->owner) : null,
                    ),
                    'service'      => $this->when(
                        $this->booking->relationLoaded('service'),
                        fn () => $this->booking->service ? new ServiceResource($this->booking->service) : null,
                    ),
                    'doctor'       => $this->when(
                        $this->booking->relationLoaded('doctor'),
                        fn () => $this->booking->doctor ? new UserResource($this->booking->doctor) : null,
                    ),
                ];
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
