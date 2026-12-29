<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoctorScheduleRequest extends FormRequest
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
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_interval_minutes' => ['sometimes', 'integer', Rule::in([15, 20, 30, 45, 60])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'day_of_week.required' => 'Hari praktik wajib dipilih.',
            'day_of_week.between' => 'Hari praktik harus antara 1 (Senin) sampai 7 (Minggu).',
            'start_time.required' => 'Jam mulai praktik wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM (contoh 08:00).',
            'end_time.required' => 'Jam selesai praktik wajib diisi.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM (contoh 17:00).',
            'end_time.after' => 'Jam selesai praktik harus lebih besar dari jam mulai.',
            'slot_interval_minutes.in' => 'Interval slot harus 15, 20, 30, 45, atau 60 menit.',
        ];
    }
}
