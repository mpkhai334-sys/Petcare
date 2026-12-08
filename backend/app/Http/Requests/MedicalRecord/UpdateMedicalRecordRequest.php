<?php

namespace App\Http\Requests\MedicalRecord;

class UpdateMedicalRecordRequest extends StoreMedicalRecordRequest
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $record = $this->route('medicalRecord');
        $existingFollowUp = $record?->follow_up_date?->format('Y-m-d');
        $incomingFollowUp = $this->input('follow_up_date');

        $followUpRules = ['sometimes', 'nullable', 'date'];
        if (is_string($incomingFollowUp) && $incomingFollowUp !== '' && $incomingFollowUp !== $existingFollowUp) {
            $followUpRules[] = 'after_or_equal:today';
        }

        return [
            'diagnosis'          => ['sometimes', 'required', 'string', 'max:5000'],
            'treatment'          => ['sometimes', 'required', 'string', 'max:5000'],
            'prescription'       => ['sometimes', 'nullable', 'string', 'max:5000'],
            'weight_at_visit'    => ['sometimes', 'nullable', 'numeric', 'min:0.01', 'max:9999.99'],
            'follow_up_date'     => $followUpRules,
            'attachments'        => ['sometimes', 'nullable', 'array', 'max:10'],
            'attachments.*'      => ['string', 'max:500', 'not_regex:/\.\./'],
            'attachment_files'   => ['sometimes', 'nullable', 'array', 'max:5'],
            'attachment_files.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
