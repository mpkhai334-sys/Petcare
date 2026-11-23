<?php

namespace App\Http\Requests\MedicalRecord;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicalRecordRequest extends FormRequest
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
            'booking_id'         => ['required', 'integer', 'exists:bookings,id', 'unique:medical_records,booking_id'],
            'diagnosis'          => ['required', 'string', 'max:5000'],
            'treatment'          => ['required', 'string', 'max:5000'],
            'prescription'       => ['nullable', 'string', 'max:5000'],
            'weight_at_visit'    => ['nullable', 'numeric', 'min:0.01', 'max:9999.99'],
            'follow_up_date'     => ['nullable', 'date', 'after_or_equal:today'],
            'attachments'        => ['nullable', 'array', 'max:10'],
            'attachments.*'      => ['string', 'max:500', 'not_regex:/\.\./'],
            'attachment_files'   => ['nullable', 'array', 'max:5'],
            'attachment_files.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'complete_booking'   => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'booking_id.required'            => 'Booking wajib dipilih.',
            'booking_id.integer'             => 'ID booking tidak valid.',
            'booking_id.exists'              => 'Data booking tidak ditemukan.',
            'booking_id.unique'              => 'Booking ini sudah memiliki rekam medis.',
            'diagnosis.required'             => 'Diagnosis wajib diisi.',
            'diagnosis.string'               => 'Diagnosis harus berupa teks.',
            'diagnosis.max'                  => 'Diagnosis maksimal 5000 karakter.',
            'treatment.required'             => 'Tindakan medis wajib diisi.',
            'treatment.string'               => 'Tindakan medis harus berupa teks.',
            'treatment.max'                  => 'Tindakan medis maksimal 5000 karakter.',
            'prescription.string'            => 'Resep obat harus berupa teks.',
            'prescription.max'               => 'Resep obat maksimal 5000 karakter.',
            'weight_at_visit.numeric'        => 'Berat badan saat kunjungan harus berupa angka.',
            'weight_at_visit.min'            => 'Berat badan minimal 0.01 kg.',
            'weight_at_visit.max'            => 'Berat badan maksimal 9999.99 kg.',
            'follow_up_date.date'            => 'Format tanggal kontrol ulang tidak valid.',
            'follow_up_date.after_or_equal'  => 'Tanggal kontrol ulang tidak boleh di masa lalu.',
            'attachments.array'              => 'Lampiran harus berupa array.',
            'attachments.max'                => 'Maksimal 10 path lampiran.',
            'attachments.*.string'           => 'Path lampiran harus berupa teks.',
            'attachments.*.max'              => 'Path lampiran maksimal 500 karakter.',
            'attachments.*.not_regex'        => 'Path lampiran tidak valid.',
            'attachment_files.array'         => 'File lampiran harus berupa array.',
            'attachment_files.max'           => 'Maksimal 5 file lampiran per permintaan.',
            'attachment_files.*.file'        => 'Lampiran harus berupa file yang valid.',
            'attachment_files.*.mimes'       => 'Format file lampiran harus jpg, jpeg, png, atau pdf.',
            'attachment_files.*.max'         => 'Ukuran file lampiran maksimal 5 MB.',
            'complete_booking.boolean'       => 'Status penyelesaian booking harus berupa boolean.',
        ];
    }
}
