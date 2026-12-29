<?php

namespace App\Http\Requests\Pet;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePetRequest extends FormRequest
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
            'owner_id' => ['required', 'integer', 'exists:owners,id'],
            'name' => ['required', 'string', 'max:255'],
            'species' => ['required', 'string', Rule::in(['dog', 'cat', 'other'])],
            'breed' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', 'string', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'weight' => ['nullable', 'numeric', 'min:0.01', 'max:9999.99'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'owner_id.required' => 'Pemilik hewan wajib dipilih.',
            'owner_id.integer' => 'ID pemilik tidak valid.',
            'owner_id.exists' => 'Data pemilik tidak ditemukan.',
            'name.required' => 'Nama hewan wajib diisi.',
            'name.string' => 'Nama hewan harus berupa teks.',
            'name.max' => 'Nama hewan maksimal 255 karakter.',
            'species.required' => 'Jenis hewan wajib dipilih.',
            'species.in' => 'Jenis hewan harus dog, cat, atau other.',
            'breed.string' => 'Ras hewan harus berupa teks.',
            'breed.max' => 'Ras hewan maksimal 255 karakter.',
            'gender.required' => 'Jenis kelamin hewan wajib dipilih.',
            'gender.in' => 'Jenis kelamin hewan harus male atau female.',
            'birth_date.date' => 'Format tanggal lahir tidak valid.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'weight.numeric' => 'Berat badan harus berupa angka.',
            'weight.min' => 'Berat badan minimal 0.01 kg.',
            'weight.max' => 'Berat badan maksimal 9999.99 kg.',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 2000 karakter.',
            'photo.file' => 'Foto hewan harus berupa file yang valid.',
            'photo.image' => 'Foto hewan harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto hewan maksimal 2 MB.',
            'remove_photo.boolean' => 'Nilai hapus foto tidak valid.',
        ];
    }
}
