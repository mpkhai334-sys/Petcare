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
use Throwable;

class MedicalRecordService
{
    private const MAX_ATTACHMENTS = 10;

    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function create(array $data, User $doctor, array $uploadedFiles = []): MedicalRecord
    {
        $newlyStoredPaths = [];

        try {
            return DB::transaction(function () use ($data, $doctor, $uploadedFiles, &$newlyStoredPaths): MedicalRecord {
                $booking = Booking::whereKey($data['booking_id'])
                    ->with(['pet', 'reservations'])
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
                    [],
                    $uploadedFiles,
                    (int) $booking->pet_id,
                    $newlyStoredPaths,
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

                    $booking->reservations()
                        ->whereIn('status', ['reserved', 'in_use'])
                        ->update(['status' => 'finished']);
                }

                return $record->refresh();
            });
        } catch (Throwable $exception) {
            if (! empty($newlyStoredPaths)) {
                Storage::disk('local')->delete($newlyStoredPaths);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function update(MedicalRecord $medicalRecord, array $data, User $doctor, array $uploadedFiles = []): MedicalRecord
    {
        if ((int) $medicalRecord->doctor_id !== (int) $doctor->id) {
            throw new AuthorizationException('Anda hanya dapat mengubah rekam medis yang Anda buat sendiri.');
        }

        $newlyStoredPaths = [];

        try {
            return DB::transaction(function () use ($medicalRecord, $data, $uploadedFiles, &$newlyStoredPaths): MedicalRecord {
                $lockedRecord = MedicalRecord::whereKey($medicalRecord->id)->lockForUpdate()->firstOrFail();
                $existingPaths = array_values(array_filter(
                    $lockedRecord->attachments ?? [],
                    fn ($item) => is_string($item) && trim($item) !== '',
                ));

                $payload = [];

                foreach (['diagnosis', 'treatment', 'prescription', 'weight_at_visit', 'follow_up_date'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $payload[$field] = $data[$field];
                    }
                }

                $removedPaths = [];

                if (array_key_exists('attachments', $data) || ! empty($uploadedFiles)) {
                    $basePaths = $existingPaths;

                    if (array_key_exists('attachments', $data)) {
                        $requestedPaths = array_values(array_filter(
                            $data['attachments'] ?? [],
                            fn ($item) => is_string($item) && trim($item) !== '',
                        ));

                        $invalidPaths = array_diff($requestedPaths, $existingPaths);
                        if (! empty($invalidPaths)) {
                            throw ValidationException::withMessages([
                                'attachments' => ['Path lampiran tidak valid atau bukan milik rekam medis ini.'],
                            ]);
                        }

                        $basePaths = $requestedPaths;
                        $removedPaths = array_values(array_diff($existingPaths, $requestedPaths));
                    }

                    $payload['attachments'] = $this->mergeAttachments(
                        $basePaths,
                        $uploadedFiles,
                        (int) $lockedRecord->pet_id,
                        $newlyStoredPaths,
                    );
                }

                if (! empty($payload)) {
                    $lockedRecord->update($payload);
                }

                if (array_key_exists('weight_at_visit', $data) && $data['weight_at_visit'] !== null) {
                    $latestRecordId = MedicalRecord::where('pet_id', $lockedRecord->pet_id)
                        ->max('id');

                    if ((int) $latestRecordId === (int) $lockedRecord->id) {
                        $lockedRecord->pet?->update(['weight' => $data['weight_at_visit']]);
                    }
                }

                if (! empty($removedPaths)) {
                    DB::afterCommit(static function () use ($removedPaths): void {
                        Storage::disk('local')->delete($removedPaths);
                    });
                }

                return $lockedRecord->fresh();
            });
        } catch (Throwable $exception) {
            if (! empty($newlyStoredPaths)) {
                Storage::disk('local')->delete($newlyStoredPaths);
            }

            throw $exception;
        }
    }

    /**
     * @param  array<int, string>  $basePaths
     * @param  array<int, UploadedFile>  $uploadedFiles
     * @param  array<int, string>  $newlyStoredPaths
     * @return array<int, string>|null
     */
    private function mergeAttachments(
        array $basePaths,
        array $uploadedFiles,
        int $petId,
        array &$newlyStoredPaths,
    ): ?array {
        $paths = array_values(array_filter(
            $basePaths,
            fn ($item) => is_string($item) && trim($item) !== '',
        ));

        $validUploadedFiles = array_values(array_filter(
            $uploadedFiles,
            fn ($file) => $file instanceof UploadedFile,
        ));

        if ((count(array_unique($paths)) + count($validUploadedFiles)) > self::MAX_ATTACHMENTS) {
            throw ValidationException::withMessages([
                'attachment_files' => ['Total lampiran per rekam medis maksimal ' . self::MAX_ATTACHMENTS . ' file.'],
            ]);
        }

        foreach ($validUploadedFiles as $file) {
            $stored = Storage::disk('local')->putFile('medical-records/' . $petId, $file);
            if (is_string($stored) && $stored !== '') {
                $paths[] = $stored;
                $newlyStoredPaths[] = $stored;
            }
        }

        $unique = array_values(array_unique($paths));

        return empty($unique) ? null : $unique;
    }
}
