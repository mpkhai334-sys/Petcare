<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

class StoreOwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $email = strtolower(trim($this->input('email')));

            $this->merge([
                'email' => $email === '' ? null : $email,
            ]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'    => ['required', 'string', 'max:255'],
            'phone'   => ['required', 'string', 'max:30'],
            'email'   => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'  => 'Nama pemilik wajib diisi.',
            'name.string'    => 'Nama pemilik harus berupa teks.',
            'name.max'       => 'Nama pemilik maksimal 255 karakter.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.string'   => 'Nomor telepon harus berupa teks.',
            'phone.max'      => 'Nomor telepon maksimal 30 karakter.',
            'email.string'   => 'Email harus berupa teks.',
            'email.email'    => 'Format email tidak valid.',
            'email.max'      => 'Email maksimal 255 karakter.',
            'address.string' => 'Alamat harus berupa teks.',
            'address.max'    => 'Alamat maksimal 1000 karakter.',
        ];
    }
}
