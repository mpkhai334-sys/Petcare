<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardSummaryRequest extends FormRequest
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
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2037-12-31'],
            'date_from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2037-12-31'],
            'date_to' => array_merge(
                ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2037-12-31'],
                $this->filled('date_from') ? ['after_or_equal:date_from'] : [],
            ),
            'doctor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.date_format' => 'Format tanggal referensi harus YYYY-MM-DD.',
            'date_from.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'date_to.date_format' => 'Format tanggal selesai harus YYYY-MM-DD.',
            'date_to.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'doctor_id.integer' => 'ID dokter tidak valid.',
            'doctor_id.exists' => 'Data dokter tidak ditemukan.',
        ];
    }
}
