<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VaccinationRecordResource extends JsonResource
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
            'pet_id' => $this->pet_id,
            'doctor_id' => $this->doctor_id,
            'medical_record_id' => $this->medical_record_id,
            'vaccine_name' => $this->vaccine_name,
            'administered_at' => $this->administered_at?->format('Y-m-d'),
            'next_due_date' => $this->next_due_date?->format('Y-m-d'),
            'batch_number' => $this->batch_number,
            'notes' => $this->notes,
            'pet' => new PetResource($this->whenLoaded('pet')),
            'doctor' => $this->whenLoaded('doctor', function () use ($request) {
                if ($this->doctor === null) {
                    return null;
                }

                return $request->user()?->isCustomer()
                    ? new PublicStaffResource($this->doctor)
                    : new UserResource($this->doctor);
            }),
            'medical_record' => $this->whenLoaded('medicalRecord', function () {
                if ($this->medicalRecord === null) {
                    return null;
                }

                return [
                    'id' => $this->medicalRecord->id,
                    'diagnosis' => $this->medicalRecord->diagnosis,
                ];
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
