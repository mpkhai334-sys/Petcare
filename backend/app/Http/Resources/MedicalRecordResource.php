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
        $routeName = $request->user()?->isCustomer()
            ? 'portal.medical-records.attachments.show'
            : 'medical-records.attachments.show';

        $attachments = collect($this->attachments ?? [])
            ->filter(fn ($item) => is_string($item) && trim($item) !== '')
            ->values()
            ->map(function (string $item, int $index) use ($routeName): string {
                return route($routeName, [
                    'medicalRecord' => $this->id,
                    'index' => $index,
                ]);
            })
            ->all();

        return [
            'id' => $this->id,
            'booking_id' => $this->booking_id,
            'pet_id' => $this->pet_id,
            'doctor_id' => $this->doctor_id,
            'diagnosis' => $this->diagnosis,
            'treatment' => $this->treatment,
            'prescription' => $this->prescription,
            'weight_at_visit' => $this->weight_at_visit !== null ? (float) $this->weight_at_visit : null,
            'follow_up_date' => $this->follow_up_date?->format('Y-m-d'),
            'attachments' => $attachments,
            'pet' => new PetResource($this->whenLoaded('pet')),
            'doctor' => $this->whenLoaded('doctor', function () use ($request) {
                if ($this->doctor === null) {
                    return null;
                }

                return $request->user()?->isCustomer()
                    ? new PublicStaffResource($this->doctor)
                    : new UserResource($this->doctor);
            }),
            'booking' => $this->whenLoaded('booking', function () {
                if ($this->booking === null) {
                    return null;
                }

                return [
                    'id' => $this->booking->id,
                    'code' => $this->booking->code,
                    'booking_date' => $this->booking->booking_date?->format('Y-m-d'),
                    'start_time' => $this->booking->start_time,
                    'end_time' => $this->booking->end_time,
                    'status' => $this->booking->status,
                    'service' => $this->when(
                        $this->booking->relationLoaded('service'),
                        fn () => $this->booking->service ? new ServiceResource($this->booking->service) : null,
                    ),
                ];
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
