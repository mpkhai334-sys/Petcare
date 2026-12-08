<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pet_id'       => ['required', 'integer', 'exists:pets,id'],
            'service_id'   => ['required', 'integer', 'exists:services,id'],
            'doctor_id'    => ['required', 'integer', 'exists:users,id'],
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time'   => ['required', 'date_format:H:i'],
            'complaint'    => ['nullable', 'string', 'max:1000'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'pet_id.required'       => 'Peliharaan wajib dipilih.',
            'pet_id.exists'         => 'Data peliharaan tidak ditemukan.',
            'service_id.required'   => 'Layanan klinis wajib dipilih.',
            'service_id.exists'     => 'Data layanan tidak ditemukan.',
            'doctor_id.required'    => 'Dokter pemeriksa wajib dipilih.',
            'doctor_id.exists'      => 'Data dokter tidak ditemukan.',
            'booking_date.required'       => 'Tanggal janji temu wajib diisi.',
            'booking_date.date_format'    => 'Format tanggal janji temu harus YYYY-MM-DD.',
            'booking_date.after_or_equal' => 'Tanggal janji temu tidak boleh di masa lalu.',
            'start_time.required'   => 'Jam mulai pemeriksaan wajib diisi.',
            'start_time.date_format'=> 'Format jam mulai harus JJ:MM (contoh 09:00).',
        ];
    }
}
