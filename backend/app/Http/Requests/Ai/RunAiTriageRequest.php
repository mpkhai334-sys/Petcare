<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;

class RunAiTriageRequest extends FormRequest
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
            'pet_id' => ['nullable', 'integer'],
            'symptoms' => ['required', 'string', 'min:10', 'max:1000'],
            'duration_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'consent_accepted' => ['required', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'symptoms.required' => 'Keluhan atau gejala hewan wajib diisi.',
            'symptoms.min' => 'Jelaskan keluhan minimal 10 karakter agar analisis akurat.',
            'symptoms.max' => 'Keluhan maksimal 1000 karakter.',
            'duration_days.integer' => 'Durasi gejala harus berupa angka hari.',
            'duration_days.min' => 'Durasi gejala tidak boleh negatif.',
            'duration_days.max' => 'Durasi gejala maksimal 365 hari.',
            'consent_accepted.required' => 'Persetujuan privasi dan batas non-diagnosis AI wajib disetujui.',
            'consent_accepted.accepted' => 'Persetujuan privasi dan batas non-diagnosis AI wajib disetujui.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('symptoms'))) {
            $this->merge([
                'symptoms' => trim($this->input('symptoms')),
            ]);
        }

        if ($this->input('pet_id') === '' || $this->input('pet_id') === null) {
            $this->merge(['pet_id' => null]);
        }

        if ($this->input('duration_days') === '' || $this->input('duration_days') === null) {
            $this->merge(['duration_days' => null]);
        }
    }
}
