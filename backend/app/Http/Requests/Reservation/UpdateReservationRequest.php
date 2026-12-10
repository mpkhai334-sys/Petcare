<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateReservationRequest extends StoreReservationRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['sometimes', 'required', 'integer', 'exists:rooms,id'],
            'booking_id' => ['sometimes', 'nullable', 'integer', 'exists:bookings,id'],
            'start_at' => ['sometimes', 'required', 'date'],
            'end_at' => array_merge(
                ['sometimes', 'required', 'date'],
                $this->filled('start_at') ? ['after:start_at'] : [],
            ),
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
