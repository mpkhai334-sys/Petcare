<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceRequest extends FormRequest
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
            'name'             => ['required', 'string', 'max:255'],
            'category'         => ['required', 'string', 'max:100'],
            'price'            => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:720'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required'             => 'Nama layanan wajib diisi.',
            'name.string'               => 'Nama layanan harus berupa teks.',
            'name.max'                  => 'Nama layanan maksimal 255 karakter.',
            'category.required'         => 'Kategori layanan wajib diisi.',
            'category.string'           => 'Kategori layanan harus berupa teks.',
            'category.max'              => 'Kategori layanan maksimal 100 karakter.',
            'price.required'            => 'Harga layanan wajib diisi.',
            'price.numeric'             => 'Harga layanan harus berupa angka.',
            'price.min'                 => 'Harga layanan tidak boleh negatif.',
            'price.max'                 => 'Harga layanan melebihi batas maksimum.',
            'duration_minutes.required' => 'Durasi layanan wajib diisi.',
            'duration_minutes.integer'  => 'Durasi layanan harus berupa bilangan bulat.',
            'duration_minutes.min'      => 'Durasi layanan minimal 5 menit.',
            'duration_minutes.max'      => 'Durasi layanan maksimal 720 menit (12 jam).',
            'is_active.boolean'         => 'Status aktif harus berupa boolean.',
        ];
    }
}
