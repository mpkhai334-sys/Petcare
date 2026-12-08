<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TopTreatmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date_from'         => ['nullable', 'date_format:Y-m-d'],
            'date_to'           => array_merge(
                ['nullable', 'date_format:Y-m-d'],
                $this->filled('date_from') ? ['after_or_equal:date_from'] : [],
            ),
            'limit'             => ['nullable', 'integer', 'min:1', 'max:20'],
            'include_cancelled' => ['nullable', 'boolean'],
            'doctor_id'         => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_from.date_format'     => 'Format tanggal mulai harus YYYY-MM-DD.',
            'date_to.date_format'       => 'Format tanggal selesai harus YYYY-MM-DD.',
            'date_to.after_or_equal'    => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'limit.integer'             => 'Batas jumlah layanan harus berupa angka.',
            'limit.min'                 => 'Batas jumlah layanan minimal 1.',
            'limit.max'                 => 'Batas jumlah layanan maksimal 20.',
            'include_cancelled.boolean' => 'Parameter include_cancelled harus berupa boolean.',
            'doctor_id.integer'         => 'ID dokter tidak valid.',
            'doctor_id.exists'          => 'Data dokter tidak ditemukan.',
        ];
    }
}
