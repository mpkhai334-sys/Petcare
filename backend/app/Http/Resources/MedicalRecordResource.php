<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicalRecordResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $attachments = collect($this->attachments ?? [])
            ->filter(fn ($item) => is_string($item) && $item !== '')
            ->map(function (string $item): string {
                if (str_starts_with($item, 'http://') || str_starts_with($item, 'https://')) {
                    return $item;
                }

                return asset('storage/' . ltrim($item, '/'));
            })
            ->values()
            ->all();

        return [
            'id'              => $this->id,
            'booking_id'      => $this->booking_id,
            'pet_id'          => $this->pet_id,
            'doctor_id'       => $this->doctor_id,
            'diagnosis'       => $this->diagnosis,
            'treatment'       => $this->treatment,
            'prescription'    => $this->prescription,
            'weight_at_visit' => $this->weight_at_visit !== null ? (float) $this->weight_at_visit : null,
            'follow_up_date'  => $this->follow_up_date?->format('Y-m-d'),
            'attachments'     => $attachments,
            'pet'             => new PetResource($this->whenLoaded('pet')),
            'doctor'          => new UserResource($this->whenLoaded('doctor')),
            'booking'         => $this->whenLoaded('booking', function () {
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
                    'service'      => $this->when(
                        $this->booking->relationLoaded('service'),
                        fn () => $this->booking->service ? new ServiceResource($this->booking->service) : null,
                    ),
                ];
            }),
            'created_at'      => $this->created_at?->toISOString(),
            'updated_at'      => $this->updated_at?->toISOString(),
        ];
    }
}
