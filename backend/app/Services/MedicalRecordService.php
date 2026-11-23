<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MedicalRecordService
{
    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function create(array $data, User $doctor, array $uploadedFiles = []): MedicalRecord
    {
        return DB::transaction(function () use ($data, $doctor, $uploadedFiles): MedicalRecord {
            $booking = Booking::whereKey($data['booking_id'])
                ->with(['pet', 'reservation'])
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $booking->doctor_id !== (int) $doctor->id) {
                throw new AuthorizationException('Anda hanya dapat mengisi rekam medis untuk booking yang ditangani oleh Anda.');
            }

            if (! in_array($booking->status, ['in_progress', 'done'], true)) {
                throw ValidationException::withMessages([
                    'booking_id' => ['Rekam medis hanya dapat dibuat untuk booking berstatus in_progress atau done.'],
                ]);
            }

            if (MedicalRecord::where('booking_id', $booking->id)->exists()) {
                throw ValidationException::withMessages([
                    'booking_id' => ['Booking ini sudah memiliki rekam medis.'],
                ]);
            }

            $attachments = $this->mergeAttachments(
                $data['attachments'] ?? [],
                $uploadedFiles,
                (int) $booking->pet_id,
            );

            $record = MedicalRecord::create([
                'booking_id'      => $booking->id,
                'pet_id'          => $booking->pet_id,
                'doctor_id'       => $doctor->id,
                'diagnosis'       => $data['diagnosis'],
                'treatment'       => $data['treatment'],
                'prescription'    => $data['prescription'] ?? null,
                'weight_at_visit' => $data['weight_at_visit'] ?? null,
                'follow_up_date'  => $data['follow_up_date'] ?? null,
                'attachments'     => $attachments,
            ]);

            if (isset($data['weight_at_visit']) && $data['weight_at_visit'] !== null && $booking->pet !== null) {
                $booking->pet->update(['weight' => $data['weight_at_visit']]);
            }

            $completeBooking = array_key_exists('complete_booking', $data)
                ? (bool) $data['complete_booking']
                : true;

            if ($completeBooking && $booking->status === 'in_progress') {
                $booking->update(['status' => 'done']);

                if ($booking->reservation !== null && in_array($booking->reservation->status, ['reserved', 'in_use'], true)) {
                    $booking->reservation->update(['status' => 'finished']);
                }
            }

            return $record->refresh();
        });
    }

    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function update(MedicalRecord $medicalRecord, array $data, User $doctor, array $uploadedFiles = []): MedicalRecord
    {
        if ((int) $medicalRecord->doctor_id !== (int) $doctor->id) {
            throw new AuthorizationException('Anda hanya dapat mengubah rekam medis yang Anda buat sendiri.');
        }

        return DB::transaction(function () use ($medicalRecord, $data, $uploadedFiles): MedicalRecord {
            $payload = [];

            foreach (['diagnosis', 'treatment', 'prescription', 'weight_at_visit', 'follow_up_date'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }

            if (array_key_exists('attachments', $data) || ! empty($uploadedFiles)) {
                $basePaths = array_key_exists('attachments', $data)
                    ? ($data['attachments'] ?? [])
                    : ($medicalRecord->attachments ?? []);

                $payload['attachments'] = $this->mergeAttachments(
                    $basePaths,
                    $uploadedFiles,
                    (int) $medicalRecord->pet_id,
                );
            }

            if (! empty($payload)) {
                $medicalRecord->update($payload);
            }

            if (array_key_exists('weight_at_visit', $data) && $data['weight_at_visit'] !== null) {
                $medicalRecord->pet?->update(['weight' => $data['weight_at_visit']]);
            }

            return $medicalRecord->fresh();
        });
    }

    /**
     * @param  array<int, string>  $basePaths
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @return array<int, string>|null
     */
    private function mergeAttachments(array $basePaths, array $uploadedFiles, int $petId): ?array
    {
        $paths = array_values(array_filter(
            $basePaths,
            fn ($item) => is_string($item) && trim($item) !== '',
        ));

        foreach ($uploadedFiles as $file) {
            if ($file instanceof UploadedFile) {
                $stored = Storage::disk('public')->putFile('medical-records/' . $petId, $file);
                if (is_string($stored) && $stored !== '') {
                    $paths[] = $stored;
                }
            }
        }

        $unique = array_values(array_unique($paths));

        return empty($unique) ? null : $unique;
    }
}
