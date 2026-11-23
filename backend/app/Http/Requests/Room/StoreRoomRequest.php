<?php

namespace App\Http\Requests\Room;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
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
            'name'      => ['required', 'string', 'max:255'],
            'type'      => ['required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'     => 'Nama ruangan wajib diisi.',
            'name.string'       => 'Nama ruangan harus berupa teks.',
            'name.max'          => 'Nama ruangan maksimal 255 karakter.',
            'type.required'     => 'Tipe ruangan wajib diisi.',
            'type.string'       => 'Tipe ruangan harus berupa teks.',
            'type.max'          => 'Tipe ruangan maksimal 100 karakter.',
            'is_active.boolean' => 'Status aktif harus berupa boolean.',
        ];
    }
}
