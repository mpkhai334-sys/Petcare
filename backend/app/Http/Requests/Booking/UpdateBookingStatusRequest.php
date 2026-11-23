<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:pending,confirmed,in_progress,done,cancelled'],
            'notes'  => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status baru wajib disertakan.',
            'status.in'       => 'Pilihan status tidak valid. Status yang diizinkan: pending, confirmed, in_progress, done, cancelled.',
        ];
    }
}
