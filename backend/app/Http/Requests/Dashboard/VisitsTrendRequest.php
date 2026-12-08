<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VisitsTrendRequest extends FormRequest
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
            'period'    => ['nullable', 'string', Rule::in(['monthly', 'daily'])],
            'months'    => ['nullable', 'integer', 'min:1', 'max:12'],
            'days'      => ['nullable', 'integer', 'min:1', 'max:60'],
            'doctor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period.in'         => 'Periode tren harus monthly atau daily.',
            'months.integer'    => 'Jumlah bulan harus berupa angka.',
            'months.min'        => 'Jumlah bulan minimal 1.',
            'months.max'        => 'Jumlah bulan maksimal 12.',
            'days.integer'      => 'Jumlah hari harus berupa angka.',
            'days.min'          => 'Jumlah hari minimal 1.',
            'days.max'          => 'Jumlah hari maksimal 60.',
            'doctor_id.integer' => 'ID dokter tidak valid.',
            'doctor_id.exists'  => 'Data dokter tidak ditemukan.',
        ];
    }
}
