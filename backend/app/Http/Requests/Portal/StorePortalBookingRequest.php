<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePortalBookingRequest extends FormRequest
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
        $maxDate = now()->addMonthsNoOverflow(6)->format('Y-m-d');

        return [
            'pet_id' => ['required', 'integer', 'exists:pets,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'doctor_id' => ['required', 'integer', 'exists:users,id'],
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.$maxDate],
            'start_time' => ['required', 'date_format:H:i'],
            'complaint' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pet_id.required' => 'Hewan peliharaan wajib dipilih.',
            'pet_id.exists' => 'Data hewan tidak ditemukan.',
            'service_id.required' => 'Layanan wajib dipilih.',
            'service_id.exists' => 'Data layanan tidak ditemukan.',
            'doctor_id.required' => 'Dokter wajib dipilih.',
            'doctor_id.exists' => 'Data dokter tidak ditemukan.',
            'booking_date.required' => 'Tanggal booking wajib diisi.',
            'booking_date.date_format' => 'Format tanggal booking harus YYYY-MM-DD.',
            'booking_date.after_or_equal' => 'Tanggal booking tidak boleh di masa lalu.',
            'booking_date.before_or_equal' => 'Tanggal booking maksimal 6 bulan ke depan.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus HH:MM (contoh: 09:00).',
        ];
    }
}
