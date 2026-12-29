<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(
        private readonly ?DoctorScheduleService $doctorScheduleService = null,
    ) {}

    /**
     * State transition matrix for booking lifecycle.
     */
    public const ALLOWED_TRANSITIONS = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['in_progress', 'cancelled'],
        'in_progress' => ['done'],
        'done' => [],
        'cancelled' => [],
    ];

    /**
     * Check if a doctor has an overlapping booking at the given date and time window.
     */
    public function hasDoctorConflict(
        int $doctorId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $excludeBookingId = null,
        bool $forUpdate = false,
    ): bool {
        $normalizedDate = Carbon::parse($date)->format('Y-m-d');
        $normalizedStart = Carbon::createFromTimeString($startTime)->format('H:i:s');
        $normalizedEnd = Carbon::createFromTimeString($endTime)->format('H:i:s');

        $query = Booking::where('doctor_id', $doctorId)
            ->where('status', '!=', 'cancelled')
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->where(function ($q) use ($normalizedStart, $normalizedEnd) {
                $q->where('start_time', '<', $normalizedEnd)
                    ->where('end_time', '>', $normalizedStart);
            });

        $this->applyDateEquals($query, 'booking_date', $normalizedDate);

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->exists();
    }

    /**
     * Check if the same pet already has an overlapping booking at the given date and time window.
     */
    public function hasPetConflict(
        int $petId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $excludeBookingId = null,
        bool $forUpdate = false,
    ): bool {
        $normalizedDate = Carbon::parse($date)->format('Y-m-d');
        $normalizedStart = Carbon::createFromTimeString($startTime)->format('H:i:s');
        $normalizedEnd = Carbon::createFromTimeString($endTime)->format('H:i:s');

        $query = Booking::where('pet_id', $petId)
            ->where('status', '!=', 'cancelled')
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->where(function ($q) use ($normalizedStart, $normalizedEnd) {
                $q->where('start_time', '<', $normalizedEnd)
                    ->where('end_time', '>', $normalizedStart);
            });

        $this->applyDateEquals($query, 'booking_date', $normalizedDate);

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->exists();
    }

    /**
     * Calculate end time based on start time and service duration in minutes.
     */
    public function calculateEndTime(string $startTime, int $durationMinutes): string
    {
        return Carbon::createFromTimeString($startTime)
            ->addMinutes($durationMinutes)
            ->format('H:i:s');
    }

    /**
     * Generate unique booking code in format BK-YYYYMMDD-NNN.
     */
    public function generateBookingCode(string $date, int $offset = 0): string
    {
        $dateKey = Carbon::parse($date)->format('Ymd');
        $prefix = 'BK-'.$dateKey.'-';

        $codes = Booking::where('code', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('code');

        $maxSequence = 0;
        foreach ($codes as $existingCode) {
            if (preg_match('/^BK-\d{8}-(\d+)$/', (string) $existingCode, $matches) === 1) {
                $maxSequence = max($maxSequence, (int) $matches[1]);
            }
        }

        return sprintf('%s%03d', $prefix, $maxSequence + 1 + $offset);
    }

    /**
     * Create a new booking with conflict detection and automated data mapping.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException|AuthorizationException
     */
    public function createBooking(array $data, int|User $actor): Booking
    {
        $user = $actor instanceof User ? $actor : User::findOrFail($actor);

        if ($user->isDoctor() && (int) $data['doctor_id'] !== (int) $user->id) {
            throw new AuthorizationException('Dokter hanya dapat membuat booking untuk jadwalnya sendiri.');
        }

        $normalizedDate = Carbon::parse($data['booking_date'])->format('Y-m-d');
        $maxAttempts = 3;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            try {
                return DB::transaction(function () use ($data, $normalizedDate, $user, $attempt): Booking {
                    $pet = Pet::whereKey($data['pet_id'])->lockForUpdate()->firstOrFail();

                    if ($user->isCustomer()) {
                        $ownerProfile = $user->ownerProfile;
                        if ($ownerProfile === null || (int) $pet->owner_id !== (int) $ownerProfile->id) {
                            throw new AuthorizationException('Anda hanya dapat membuat janji temu untuk hewan peliharaan milik Anda sendiri.');
                        }
                    }

                    $service = Service::whereKey($data['service_id'])->sharedLock()->firstOrFail();

                    if (! $service->is_active) {
                        throw ValidationException::withMessages([
                            'service_id' => ['Layanan yang dipilih sedang tidak aktif.'],
                        ]);
                    }

                    $startCarbon = Carbon::createFromTimeString($data['start_time']);
                    $endCarbon = $startCarbon->copy()->addMinutes((int) $service->duration_minutes);

                    if (! $endCarbon->isSameDay($startCarbon)) {
                        throw ValidationException::withMessages([
                            'start_time' => ['Waktu selesai pemeriksaan tidak boleh melewati tengah malam pada hari yang sama.'],
                        ]);
                    }

                    $formattedStartTime = $startCarbon->format('H:i:s');
                    $endTime = $endCarbon->format('H:i:s');

                    if ($user->isCustomer()) {
                        $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
                        $scheduledAt = Carbon::createFromFormat('Y-m-d H:i:s', $normalizedDate.' '.$formattedStartTime, $appTimezone);
                        if ($scheduledAt->lessThanOrEqualTo(now($appTimezone))) {
                            throw ValidationException::withMessages([
                                'start_time' => ['Jam booking tidak boleh di waktu yang sudah lewat.'],
                            ]);
                        }
                    }

                    $doctor = User::whereKey($data['doctor_id'])
                        ->where('role', 'doctor')
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $doctor) {
                        throw ValidationException::withMessages([
                            'doctor_id' => ['Dokter yang dipilih tidak valid atau sedang tidak aktif.'],
                        ]);
                    }

                    $scheduleService = $this->doctorScheduleService ?? app(DoctorScheduleService::class);
                    $scheduleCheck = $scheduleService->isWithinSchedule(
                        (int) $doctor->id,
                        $normalizedDate,
                        $formattedStartTime,
                        $endTime,
                    );
                    if (! $scheduleCheck['allowed']) {
                        throw ValidationException::withMessages([
                            'start_time' => [$scheduleCheck['message'] ?? 'Jam booking berada di luar jadwal praktik dokter.'],
                        ]);
                    }

                    if ($this->hasDoctorConflict($doctor->id, $normalizedDate, $formattedStartTime, $endTime, null, true)) {
                        throw ValidationException::withMessages([
                            'start_time' => ['Dokter sudah memiliki jadwal pemeriksaan di jam tersebut. Silakan pilih jam lain.'],
                        ]);
                    }

                    if ($this->hasPetConflict($pet->id, $normalizedDate, $formattedStartTime, $endTime, null, true)) {
                        throw ValidationException::withMessages([
                            'pet_id' => ['Hewan tersebut sudah memiliki jadwal pemeriksaan lain di jam yang sama.'],
                        ]);
                    }

                    $code = $this->generateBookingCode($normalizedDate, $attempt);

                    return Booking::create([
                        'code' => $code,
                        'pet_id' => $pet->id,
                        'owner_id' => $pet->owner_id,
                        'service_id' => $service->id,
                        'doctor_id' => $doctor->id,
                        'booking_date' => $normalizedDate,
                        'start_time' => $formattedStartTime,
                        'end_time' => $endTime,
                        'price' => $service->price,
                        'status' => 'pending',
                        'complaint' => $data['complaint'] ?? null,
                        'notes' => $user->isCustomer() ? null : ($data['notes'] ?? null),
                        'created_by' => $user->id,
                    ]);
                });
            } catch (UniqueConstraintViolationException|QueryException $e) {
                if (! ($e instanceof UniqueConstraintViolationException) && ! $this->isDeadlockException($e)) {
                    throw $e;
                }

                if ($attempt === $maxAttempts - 1) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat kode booking unik.');
    }

    /**
     * Update booking status with strict state machine verification, RBAC, and room reservation sync.
     *
     * @throws ValidationException|AuthorizationException
     */
    public function updateStatus(Booking $booking, string $newStatus, User $user, ?string $notes = null): Booking
    {
        return DB::transaction(function () use ($booking, $newStatus, $user, $notes): Booking {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $current = $lockedBooking->status;

            // Check if transition is legal
            if (! in_array($newStatus, self::ALLOWED_TRANSITIONS[$current] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => ["Transisi status dari '{$current}' ke '{$newStatus}' tidak diperbolehkan."],
                ]);
            }

            // RBAC: Owners may only cancel their own bookings and never while a room is actively in_use
            if ($user->isCustomer()) {
                $ownerProfile = $user->ownerProfile;
                if ($ownerProfile === null || (int) $lockedBooking->owner_id !== (int) $ownerProfile->id) {
                    throw new AuthorizationException('Anda tidak memiliki akses untuk mengubah janji temu ini.');
                }

                if ($newStatus !== 'cancelled') {
                    throw new AuthorizationException('Pemilik hewan hanya dapat membatalkan janji temu.');
                }

                if ($lockedBooking->reservations()->where('status', 'in_use')->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages([
                        'status' => ['Janji temu tidak dapat dibatalkan karena ruangan pemeriksaan sedang digunakan. Hubungi staf klinik.'],
                    ]);
                }
            }

            // RBAC: Doctors can only touch their own bookings
            if ($user->isDoctor() && (int) $lockedBooking->doctor_id !== (int) $user->id) {
                throw new AuthorizationException('Dokter hanya dapat memperbarui status janji temu miliknya sendiri.');
            }

            // RBAC: Only doctor can complete the examination (mark as done)
            if ($newStatus === 'done' && ! $user->isDoctor()) {
                throw new AuthorizationException('Hanya dokter yang dapat menyelesaikan pemeriksaan dan mengubah status ke selesai.');
            }

            $lockedBooking->status = $newStatus;
            if ($notes !== null) {
                $lockedBooking->notes = $notes;
            }
            $lockedBooking->save();

            // Keep linked room reservation synchronized with terminal booking status
            if ($newStatus === 'cancelled') {
                $lockedBooking->reservations()
                    ->whereIn('status', ['reserved', 'in_use'])
                    ->update(['status' => 'cancelled']);
            } elseif ($newStatus === 'done') {
                $lockedBooking->reservations()
                    ->whereIn('status', ['reserved', 'in_use'])
                    ->update(['status' => 'finished']);
            }

            return $lockedBooking->fresh();
        }, 3);
    }

    private function isDeadlockException(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '40001' || in_array($driverCode, [1213, 1205], true);
    }

    private function applyDateEquals(Builder $query, string $column, string $date): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $query->whereDate($column, $date);

            return;
        }

        $query->where($column, $date);
    }
}
