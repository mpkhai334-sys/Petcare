<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'start_at' => ['required', 'date', 'after_or_equal:2000-01-01 00:00:00', 'before_or_equal:2100-12-31 23:59:59'],
            'end_at' => ['required', 'date', 'after:start_at', 'before_or_equal:2100-12-31 23:59:59'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'room_id.required' => 'Ruangan wajib dipilih.',
            'room_id.integer' => 'ID ruangan tidak valid.',
            'room_id.exists' => 'Data ruangan tidak ditemukan.',
            'booking_id.integer' => 'ID booking tidak valid.',
            'booking_id.exists' => 'Data booking tidak ditemukan.',
            'start_at.required' => 'Waktu mulai reservasi wajib diisi.',
            'start_at.date' => 'Format waktu mulai tidak valid.',
            'end_at.required' => 'Waktu selesai reservasi wajib diisi.',
            'end_at.date' => 'Format waktu selesai tidak valid.',
            'end_at.after' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 2000 karakter.',
        ];
    }
}
