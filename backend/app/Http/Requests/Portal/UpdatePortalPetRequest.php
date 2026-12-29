<?php

namespace App\Http\Requests\Portal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePortalPetRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'species' => ['sometimes', 'required', Rule::in(['dog', 'cat', 'other'])],
            'breed' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gender' => ['sometimes', 'required', Rule::in(['male', 'female'])],
            'birth_date' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'weight' => ['sometimes', 'nullable', 'numeric', 'min:0.01', 'max:9999.99'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.file' => 'Foto hewan harus berupa file yang valid.',
            'photo.image' => 'Foto hewan harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto hewan maksimal 2 MB.',
            'remove_photo.boolean' => 'Nilai hapus foto tidak valid.',
        ];
    }
}
