<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'integer', 'min:1'],
            'hash' => ['required', 'string', 'size:40'],
            'expires' => ['required', 'integer', 'min:1'],
            'signature' => ['required', 'string', 'size:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'Tautan verifikasi tidak lengkap.',
            'hash.required' => 'Tautan verifikasi tidak valid.',
            'expires.required' => 'Tautan verifikasi tidak valid.',
            'signature.required' => 'Tautan verifikasi tidak valid.',
        ];
    }
}
