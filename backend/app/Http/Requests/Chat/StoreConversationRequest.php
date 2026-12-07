<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class StoreConversationRequest extends FormRequest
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
            'owner_id'        => ['required', 'integer', 'exists:owners,id'],
            'doctor_id'       => ['nullable', 'integer', 'exists:users,id'],
            'subject'         => ['nullable', 'string', 'max:255'],
            'initial_message' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'owner_id.required'       => 'Pemilik hewan wajib dipilih.',
            'owner_id.integer'        => 'ID pemilik hewan tidak valid.',
            'owner_id.exists'         => 'Data pemilik hewan tidak ditemukan.',
            'doctor_id.integer'       => 'ID dokter tidak valid.',
            'doctor_id.exists'        => 'Data dokter tidak ditemukan.',
            'subject.string'          => 'Subjek percakapan harus berupa teks.',
            'subject.max'             => 'Subjek percakapan maksimal 255 karakter.',
            'initial_message.string'  => 'Pesan awal harus berupa teks.',
            'initial_message.max'     => 'Pesan awal maksimal 5000 karakter.',
        ];
    }
}
