<?php

namespace App\Services;

use App\Models\Owner;
use App\Models\Pet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PetService
{
    private const PHOTO_DIRECTORY = 'pets/photos';

    public function create(array $data, ?UploadedFile $photo = null): Pet
    {
        $payload = Arr::except($data, ['photo', 'remove_photo']);
        $storedPath = null;

        try {
            return DB::transaction(function () use ($payload, $photo, &$storedPath): Pet {
                if ($storedPath !== null) {
                    Storage::disk('local')->delete($storedPath);
                    $storedPath = null;
                }

                if ($photo instanceof UploadedFile) {
                    $storedPath = $this->storePhoto($photo);
                    $payload['photo_path'] = $storedPath;
                }

                return Pet::create($payload)->refresh();
            }, 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function updateForStaff(Pet $pet, array $data, ?UploadedFile $photo = null): ?Pet
    {
        $removePhoto = (bool) ($data['remove_photo'] ?? false);
        $payload = Arr::except($data, ['photo', 'remove_photo']);
        $storedPath = null;

        try {
            return DB::transaction(function () use ($pet, $payload, $photo, $removePhoto, &$storedPath): ?Pet {
                if ($storedPath !== null) {
                    Storage::disk('local')->delete($storedPath);
                    $storedPath = null;
                }

                $lockedPet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

                if (
                    isset($payload['owner_id'])
                    && (int) $payload['owner_id'] !== (int) $lockedPet->owner_id
                    && ($lockedPet->bookings()->exists() || $lockedPet->medicalRecords()->exists() || $lockedPet->vaccinationRecords()->exists())
                ) {
                    return null;
                }

                return $this->applyPhotoAndUpdate($lockedPet, $payload, $photo, $removePhoto, $storedPath);
            }, 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function updateForOwner(Pet $pet, Owner $owner, array $data, ?UploadedFile $photo = null): ?Pet
    {
        $removePhoto = (bool) ($data['remove_photo'] ?? false);
        $payload = Arr::except($data, ['photo', 'remove_photo']);
        $storedPath = null;

        try {
            return DB::transaction(function () use ($pet, $owner, $payload, $photo, $removePhoto, &$storedPath): ?Pet {
                if ($storedPath !== null) {
                    Storage::disk('local')->delete($storedPath);
                    $storedPath = null;
                }

                $lockedPet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

                if ((int) $lockedPet->owner_id !== (int) $owner->id) {
                    return null;
                }

                return $this->applyPhotoAndUpdate($lockedPet, $payload, $photo, $removePhoto, $storedPath);
            }, 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }

    public function deleteForStaff(Pet $pet): bool
    {
        return DB::transaction(function () use ($pet): bool {
            $lockedPet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

            if ($lockedPet->bookings()->exists() || $lockedPet->medicalRecords()->exists() || $lockedPet->vaccinationRecords()->exists()) {
                return false;
            }

            $oldPath = $lockedPet->photo_path;
            $lockedPet->delete();

            if (is_string($oldPath) && trim($oldPath) !== '') {
                DB::afterCommit(static function () use ($oldPath): void {
                    Storage::disk('local')->delete($oldPath);
                });
            }

            return true;
        }, 3);
    }

    public function deleteForOwner(Pet $pet, Owner $owner): string
    {
        return DB::transaction(function () use ($pet, $owner): string {
            $lockedPet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedPet->owner_id !== (int) $owner->id) {
                return 'forbidden';
            }

            if (
                $lockedPet->bookings()->exists()
                || $lockedPet->medicalRecords()->exists()
                || $lockedPet->vaccinationRecords()->exists()
            ) {
                return 'conflict';
            }

            $oldPath = $lockedPet->photo_path;
            $lockedPet->delete();

            if (is_string($oldPath) && trim($oldPath) !== '') {
                DB::afterCommit(static function () use ($oldPath): void {
                    Storage::disk('local')->delete($oldPath);
                });
            }

            return 'deleted';
        }, 3);
    }

    public function servePhoto(Pet $pet): StreamedResponse|JsonResponse
    {
        $path = $pet->photo_path;

        if (! is_string($path) || trim($path) === '' || ! Storage::disk('local')->exists($path)) {
            return response()->json(['message' => 'Foto hewan tidak ditemukan.'], 404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    private function applyPhotoAndUpdate(
        Pet $lockedPet,
        array $payload,
        ?UploadedFile $photo,
        bool $removePhoto,
        ?string &$storedPath,
    ): Pet {
        $oldPath = $lockedPet->photo_path;
        $shouldDeleteOld = false;

        if ($photo instanceof UploadedFile) {
            $storedPath = $this->storePhoto($photo);
            $payload['photo_path'] = $storedPath;
            $shouldDeleteOld = is_string($oldPath) && trim($oldPath) !== '';
        } elseif ($removePhoto) {
            $payload['photo_path'] = null;
            $shouldDeleteOld = is_string($oldPath) && trim($oldPath) !== '';
        }

        if ($payload !== []) {
            $lockedPet->update($payload);
        }

        if ($shouldDeleteOld) {
            DB::afterCommit(static function () use ($oldPath): void {
                Storage::disk('local')->delete($oldPath);
            });
        }

        return $lockedPet->fresh();
    }

    private function storePhoto(UploadedFile $photo): string
    {
        $stored = Storage::disk('local')->putFile(self::PHOTO_DIRECTORY, $photo);
        if (! is_string($stored) || $stored === '') {
            throw new RuntimeException('Gagal menyimpan foto hewan.');
        }

        return $stored;
    }
}
