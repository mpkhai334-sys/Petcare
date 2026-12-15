<?php

namespace App\Http\Requests\Vaccination;

use App\Models\VaccinationRecord;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVaccinationRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['vaccine_name', 'batch_number', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var VaccinationRecord|null $existing */
        $existing = $this->route('vaccinationRecord');
        $effectiveAdministeredAt = is_string($this->input('administered_at')) && trim($this->input('administered_at')) !== ''
            ? $this->input('administered_at')
            : $existing?->administered_at?->format('Y-m-d');

        $nextDueRules = ['sometimes', 'nullable', 'date_format:Y-m-d', 'before_or_equal:2100-12-31'];
        if ($effectiveAdministeredAt !== null) {
            $nextDueRules[] = 'after:'.$effectiveAdministeredAt;
        }

        return [
            'pet_id' => ['sometimes', 'required', 'integer', 'exists:pets,id'],
            'medical_record_id' => ['sometimes', 'nullable', 'integer', 'exists:medical_records,id'],
            'vaccine_name' => ['sometimes', 'required', 'string', 'max:150'],
            'administered_at' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'next_due_date' => $nextDueRules,
            'batch_number' => ['sometimes', 'nullable', 'string', 'max:80'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pet_id.required' => 'Hewan wajib dipilih.',
            'pet_id.integer' => 'ID hewan tidak valid.',
            'pet_id.exists' => 'Data hewan tidak ditemukan.',
            'medical_record_id.integer' => 'ID rekam medis tidak valid.',
            'medical_record_id.exists' => 'Data rekam medis tidak ditemukan.',
            'vaccine_name.required' => 'Nama vaksin wajib diisi.',
            'vaccine_name.string' => 'Nama vaksin harus berupa teks.',
            'vaccine_name.max' => 'Nama vaksin maksimal 150 karakter.',
            'administered_at.required' => 'Tanggal pemberian vaksin wajib diisi.',
            'administered_at.date_format' => 'Format tanggal pemberian harus YYYY-MM-DD.',
            'administered_at.after_or_equal' => 'Tanggal pemberian minimal tahun 2000.',
            'administered_at.before_or_equal' => 'Tanggal pemberian tidak boleh melebihi hari ini.',
            'next_due_date.date_format' => 'Format jadwal vaksin berikutnya harus YYYY-MM-DD.',
            'next_due_date.after' => 'Jadwal vaksin berikutnya harus lebih besar dari tanggal pemberian.',
            'next_due_date.before_or_equal' => 'Jadwal vaksin berikutnya maksimal tahun 2100.',
            'batch_number.string' => 'Nomor batch harus berupa teks.',
            'batch_number.max' => 'Nomor batch maksimal 80 karakter.',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 2000 karakter.',
        ];
    }
}
