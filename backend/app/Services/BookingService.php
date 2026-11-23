<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * State transition matrix for booking lifecycle.
     */
    public const ALLOWED_TRANSITIONS = [
        'pending'     => ['confirmed', 'cancelled'],
        'confirmed'   => ['in_progress', 'cancelled'],
        'in_progress' => ['done'],
        'done'        => [],
        'cancelled'   => [],
    ];

    /**
     * Check if a doctor has an overlapping booking at the given date and time window.
     */
    public function hasDoctorConflict(
        int $doctorId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $excludeBookingId = null
    ): bool {
        return Booking::where('doctor_id', $doctorId)
            ->whereDate('booking_date', $date)
            ->where('status', '!=', 'cancelled')
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->where(function ($query) use ($startTime, $endTime) {
                $query->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
            })
            ->exists();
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
    public function generateBookingCode(string $date): string
    {
        $dateKey = Carbon::parse($date)->format('Ymd');
        $prefix = 'BK-' . $dateKey . '-';

        $lastBooking = Booking::where('code', 'like', $prefix . '%')
            ->orderByDesc('code')
            ->first();

        $sequence = 1;
        if ($lastBooking && preg_match('/BK-\d+-(\d+)/', $lastBooking->code, $matches)) {
            $sequence = ((int) $matches[1]) + 1;
        }

        return sprintf('%s%03d', $prefix, $sequence);
    }

    /**
     * Create a new booking with conflict detection and automated data mapping.
     *
     * @param array<string, mixed> $data
     * @throws ValidationException
     */
    public function createBooking(array $data, int $userId): Booking
    {
        $pet = Pet::findOrFail($data['pet_id']);
        $service = Service::findOrFail($data['service_id']);
        $doctor = User::where('id', $data['doctor_id'])
            ->where('role', 'doctor')
            ->where('is_active', true)
            ->first();

        if (! $doctor) {
            throw ValidationException::withMessages([
                'doctor_id' => ['Dokter yang dipilih tidak valid atau sedang tidak aktif.'],
            ]);
        }

        $formattedStartTime = Carbon::createFromTimeString($data['start_time'])->format('H:i:s');
        $endTime = $this->calculateEndTime($formattedStartTime, (int) $service->duration_minutes);

        if ($this->hasDoctorConflict($doctor->id, $data['booking_date'], $formattedStartTime, $endTime)) {
            throw ValidationException::withMessages([
                'start_time' => ['Dokter sudah memiliki jadwal pemeriksaan di jam tersebut. Silakan pilih jam lain.'],
            ]);
        }

        return DB::transaction(function () use ($data, $pet, $service, $doctor, $formattedStartTime, $endTime, $userId) {
            $code = $this->generateBookingCode($data['booking_date']);

            return Booking::create([
                'code'         => $code,
                'pet_id'       => $pet->id,
                'owner_id'     => $pet->owner_id,
                'service_id'   => $service->id,
                'doctor_id'    => $doctor->id,
                'booking_date' => $data['booking_date'],
                'start_time'   => $formattedStartTime,
                'end_time'     => $endTime,
                'status'       => 'pending',
                'complaint'    => $data['complaint'] ?? null,
                'notes'        => $data['notes'] ?? null,
                'created_by'   => $userId,
            ]);
        });
    }

    /**
     * Update booking status with strict state machine verification and RBAC.
     *
     * @throws ValidationException|AuthorizationException
     */
    public function updateStatus(Booking $booking, string $newStatus, User $user, ?string $notes = null): Booking
    {
        $current = $booking->status;

        // Check if transition is legal
        if (! in_array($newStatus, self::ALLOWED_TRANSITIONS[$current] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => ["Transisi status dari '{$current}' ke '{$newStatus}' tidak diperbolehkan."],
            ]);
        }

        // RBAC: Doctors can only touch their own bookings
        if ($user->isDoctor() && (int) $booking->doctor_id !== (int) $user->id) {
            throw new AuthorizationException('Dokter hanya dapat memperbarui status janji temu miliknya sendiri.');
        }

        // RBAC: Only doctor can complete the examination (mark as done)
        if ($newStatus === 'done' && ! $user->isDoctor()) {
            throw new AuthorizationException('Hanya dokter yang dapat menyelesaikan pemeriksaan dan mengubah status ke selesai.');
        }

        $booking->status = $newStatus;
        if ($notes !== null) {
            $booking->notes = $notes;
        }
        $booking->save();

        return $booking;
    }
}
