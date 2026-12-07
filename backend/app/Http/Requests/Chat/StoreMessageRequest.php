<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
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
            'body'        => ['nullable', 'string', 'max:5000', 'required_without:attachment'],
            'sender_type' => ['sometimes', 'string', 'in:staff,owner'],
            'attachment'  => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required_without' => 'Pesan atau lampiran wajib diisi.',
            'body.string'           => 'Isi pesan harus berupa teks.',
            'body.max'              => 'Isi pesan maksimal 5000 karakter.',
            'sender_type.string'    => 'Tipe pengirim harus berupa teks.',
            'sender_type.in'        => 'Tipe pengirim harus staff atau owner.',
            'attachment.file'       => 'Lampiran harus berupa file yang valid.',
            'attachment.mimes'      => 'Format file lampiran harus jpg, jpeg, png, atau pdf.',
            'attachment.max'        => 'Ukuran file lampiran maksimal 5 MB.',
        ];
    }
}
