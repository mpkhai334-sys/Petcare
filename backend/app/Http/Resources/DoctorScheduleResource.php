<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DoctorScheduleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'doctor_id' => $this->doctor_id,
            'day_of_week' => (int) $this->day_of_week,
            'day_label' => $this->dayLabel(),
            'start_time' => is_string($this->start_time) ? substr($this->start_time, 0, 5) : $this->start_time,
            'end_time' => is_string($this->end_time) ? substr($this->end_time, 0, 5) : $this->end_time,
            'slot_interval_minutes' => (int) $this->slot_interval_minutes,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
