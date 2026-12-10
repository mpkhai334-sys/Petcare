<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CheckAvailabilityRequest extends FormRequest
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
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31', 'prohibits:start_at,end_at'],
            'room_id' => ['required_without:date', 'required_with:start_at,end_at', 'nullable', 'integer', 'exists:rooms,id'],
            'start_at' => ['required_without:date', 'required_with:end_at', 'nullable', 'date', 'after_or_equal:2000-01-01 00:00:00', 'before_or_equal:2100-12-31 23:59:59'],
            'end_at' => array_merge(
                ['required_without:date', 'required_with:start_at', 'nullable', 'date', 'after_or_equal:2000-01-01 00:00:00', 'before_or_equal:2100-12-31 23:59:59'],
                $this->filled('start_at') ? ['after:start_at'] : [],
            ),
            'exclude_id' => ['nullable', 'integer', 'exists:reservations,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'date.prohibits' => 'Parameter date tidak dapat digabung dengan start_at atau end_at.',
            'room_id.required_without' => 'Ruangan wajib dipilih jika tanggal timeline tidak diisi.',
            'room_id.required_with' => 'Ruangan wajib dipilih saat mengecek ketersediaan rentang waktu.',
            'room_id.integer' => 'ID ruangan tidak valid.',
            'room_id.exists' => 'Data ruangan tidak ditemukan.',
            'start_at.required_without' => 'Waktu mulai wajib diisi jika tanggal timeline tidak diisi.',
            'start_at.date' => 'Format waktu mulai tidak valid.',
            'end_at.required_without' => 'Waktu selesai wajib diisi jika tanggal timeline tidak diisi.',
            'end_at.date' => 'Format waktu selesai tidak valid.',
            'end_at.after' => 'Waktu selesai harus lebih besar dari waktu mulai.',
            'exclude_id.integer' => 'ID pengecualian reservasi tidak valid.',
            'exclude_id.exists' => 'Data reservasi pengecualian tidak ditemukan.',
        ];
    }
}
