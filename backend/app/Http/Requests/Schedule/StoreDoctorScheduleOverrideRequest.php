<?php

namespace App\Http\Requests\Schedule;

use App\Models\DoctorScheduleOverride;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoctorScheduleOverrideRequest extends FormRequest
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
            'doctor_id' => ['nullable', 'integer', 'exists:users,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'type' => ['required', 'string', Rule::in(DoctorScheduleOverride::TYPES)],
            'start_time' => ['required_if:type,custom_hours', 'nullable', 'date_format:H:i'],
            'end_time' => ['required_if:type,custom_hours', 'nullable', 'date_format:H:i', 'after:start_time'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'doctor_id.exists' => 'Data dokter tidak ditemukan.',
            'date.required' => 'Tanggal izin atau perubahan jadwal wajib diisi.',
            'date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'date.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
            'type.required' => 'Jenis perubahan jadwal wajib dipilih.',
            'type.in' => 'Jenis perubahan harus off (libur) atau custom_hours (jam khusus).',
            'start_time.required_if' => 'Jam mulai wajib diisi untuk jadwal jam khusus.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM.',
            'end_time.required_if' => 'Jam selesai wajib diisi untuk jadwal jam khusus.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM.',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'reason.required' => 'Alasan izin atau perubahan jadwal wajib diisi.',
            'reason.min' => 'Alasan minimal 3 karakter.',
            'reason.max' => 'Alasan maksimal 255 karakter.',
        ];
    }
}
