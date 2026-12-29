<?php

namespace App\Http\Requests\Schedule;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDoctorScheduleRequest extends FormRequest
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
            'day_of_week' => ['sometimes', 'required', 'integer', 'between:1,7'],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'end_time' => ['sometimes', 'required', 'date_format:H:i'],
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
            'day_of_week.between' => 'Hari praktik harus antara 1 (Senin) sampai 7 (Minggu).',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM (contoh 08:00).',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM (contoh 17:00).',
            'slot_interval_minutes.in' => 'Interval slot harus 15, 20, 30, 45, atau 60 menit.',
        ];
    }
}
