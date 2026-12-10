<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    private const ACTIVE_STATUSES = ['reserved', 'in_use'];

    private const ALLOWED_TRANSITIONS = [
        'reserved' => ['in_use', 'cancelled'],
        'in_use' => ['finished', 'cancelled'],
        'finished' => [],
        'cancelled' => [],
    ];

    /**
     * Find active reservations on a room that overlap [startAt, endAt).
     *
     * @return Collection<int, Reservation>
     */
    public function findConflicts(
        int $roomId,
        CarbonInterface $startAt,
        CarbonInterface $endAt,
        ?int $ignoreReservationId = null,
        bool $forUpdate = false,
    ): Collection {
        $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
        $startStr = $startAt->copy()->timezone($appTimezone)->format('Y-m-d H:i:s');
        $endStr = $endAt->copy()->timezone($appTimezone)->format('Y-m-d H:i:s');

        $query = Reservation::query()
            ->where('room_id', $roomId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->where('start_at', '<', $endStr)
            ->where('end_at', '>', $startStr)
            ->when($ignoreReservationId !== null, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->orderBy('start_at');

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public function hasConflict(
        int $roomId,
        CarbonInterface $startAt,
        CarbonInterface $endAt,
        ?int $ignoreReservationId = null,
        bool $forUpdate = false,
    ): bool {
        return $this->findConflicts($roomId, $startAt, $endAt, $ignoreReservationId, $forUpdate)->isNotEmpty();
    }

    public function create(array $data, User $actor): Reservation
    {
        return DB::transaction(function () use ($data, $actor): Reservation {
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();

            if (! $room->is_active) {
                throw ValidationException::withMessages([
                    'room_id' => ['Ruangan sedang tidak aktif dan tidak dapat direservasi.'],
                ]);
            }

            $bookingId = isset($data['booking_id']) ? (int) $data['booking_id'] : null;

            if ($actor->role === 'doctor' && $bookingId === null) {
                throw new AuthorizationException('Dokter wajib menautkan reservasi ruangan ke booking miliknya sendiri.');
            }

            $this->validateBookingLink(
                $bookingId,
                $actor,
                null,
                'Dokter hanya dapat membuat reservasi ruangan untuk booking miliknya sendiri.',
            );

            $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
            $startAt = Carbon::parse($data['start_at'])->timezone($appTimezone);
            $endAt = Carbon::parse($data['end_at'])->timezone($appTimezone);

            if (! $endAt->greaterThan($startAt)) {
                throw ValidationException::withMessages([
                    'end_at' => ['Waktu selesai harus lebih besar dari waktu mulai.'],
                ]);
            }

            if ($this->hasConflict($room->id, $startAt, $endAt, null, true)) {
                throw ValidationException::withMessages([
                    'start_at' => ['Ruangan sudah direservasi pada rentang waktu tersebut.'],
                ]);
            }

            $reservation = Reservation::create([
                'room_id' => $room->id,
                'booking_id' => $bookingId,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'status' => 'reserved',
                'notes' => $data['notes'] ?? null,
            ]);

            return $reservation->refresh();
        }, 3);
    }

    public function update(Reservation $reservation, array $data, User $actor): Reservation
    {
        return DB::transaction(function () use ($reservation, $data, $actor): Reservation {
            $lockedReservation = Reservation::whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentBooking = $lockedReservation->booking_id !== null
                ? Booking::whereKey($lockedReservation->booking_id)->lockForUpdate()->first()
                : null;

            $this->ensureActorCanManageReservation($currentBooking, $actor);

            if (! in_array($lockedReservation->status, self::ACTIVE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => ['Reservasi yang sudah selesai atau dibatalkan tidak dapat diubah.'],
                ]);
            }

            $roomId = (int) ($data['room_id'] ?? $lockedReservation->room_id);
            $room = Room::whereKey($roomId)->lockForUpdate()->firstOrFail();

            if (! $room->is_active) {
                throw ValidationException::withMessages([
                    'room_id' => ['Ruangan sedang tidak aktif dan tidak dapat direservasi.'],
                ]);
            }

            $bookingId = array_key_exists('booking_id', $data)
                ? ($data['booking_id'] !== null ? (int) $data['booking_id'] : null)
                : ($lockedReservation->booking_id !== null ? (int) $lockedReservation->booking_id : null);

            if ($actor->role === 'doctor' && $bookingId === null) {
                throw new AuthorizationException('Dokter tidak dapat melepas tautan booking dari reservasi ruangan.');
            }

            $this->validateBookingLink(
                $bookingId,
                $actor,
                $lockedReservation->id,
                'Dokter hanya dapat mengubah reservasi ruangan untuk booking miliknya sendiri.',
            );

            $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
            $startAt = Carbon::parse($data['start_at'] ?? $lockedReservation->start_at)->timezone($appTimezone);
            $endAt = Carbon::parse($data['end_at'] ?? $lockedReservation->end_at)->timezone($appTimezone);

            if (! $endAt->greaterThan($startAt)) {
                throw ValidationException::withMessages([
                    'end_at' => ['Waktu selesai harus lebih besar dari waktu mulai.'],
                ]);
            }

            if ($this->hasConflict($roomId, $startAt, $endAt, $lockedReservation->id, true)) {
                throw ValidationException::withMessages([
                    'start_at' => ['Ruangan sudah direservasi pada rentang waktu tersebut.'],
                ]);
            }

            $lockedReservation->update([
                'room_id' => $roomId,
                'booking_id' => $bookingId,
                'start_at' => $startAt,
                'end_at' => $endAt,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $lockedReservation->notes,
            ]);

            return $lockedReservation->fresh();
        }, 3);
    }

    public function transitionStatus(Reservation $reservation, string $newStatus, User $actor): Reservation
    {
        return DB::transaction(function () use ($reservation, $newStatus, $actor): Reservation {
            $lockedReservation = Reservation::whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentBooking = $lockedReservation->booking_id !== null
                ? Booking::whereKey($lockedReservation->booking_id)->lockForUpdate()->first()
                : null;

            $this->ensureActorCanManageReservation($currentBooking, $actor);

            $allowed = self::ALLOWED_TRANSITIONS[$lockedReservation->status] ?? [];
            if (! in_array($newStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => ["Transisi status dari '{$lockedReservation->status}' ke '{$newStatus}' tidak diperbolehkan."],
                ]);
            }

            if ($newStatus === 'in_use') {
                $room = Room::whereKey($lockedReservation->room_id)->sharedLock()->firstOrFail();
                if (! $room->is_active) {
                    throw ValidationException::withMessages([
                        'room_id' => ['Ruangan sedang tidak aktif dan tidak dapat digunakan.'],
                    ]);
                }

                if ($currentBooking !== null && in_array($currentBooking->status, ['cancelled', 'done'], true)) {
                    throw ValidationException::withMessages([
                        'booking_id' => ['Tidak dapat memulai penggunaan ruangan untuk booking yang sudah selesai atau dibatalkan.'],
                    ]);
                }
            }

            $lockedReservation->update(['status' => $newStatus]);

            return $lockedReservation->fresh();
        }, 3);
    }

    private function ensureActorCanManageReservation(?Booking $booking, User $actor): void
    {
        if ($actor->role === 'doctor') {
            if ($booking === null) {
                throw new AuthorizationException('Dokter tidak dapat mengubah reservasi ruangan standalone milik klinik.');
            }

            if ((int) $booking->doctor_id !== (int) $actor->id) {
                throw new AuthorizationException('Dokter hanya dapat mengubah reservasi ruangan untuk booking miliknya sendiri.');
            }
        }
    }

    private function validateBookingLink(
        ?int $bookingId,
        User $actor,
        ?int $ignoreReservationId,
        string $forbiddenMessage,
    ): void {
        if ($bookingId === null) {
            return;
        }

        $booking = Booking::whereKey($bookingId)->lockForUpdate()->firstOrFail();

        if ($actor->role === 'doctor' && (int) $booking->doctor_id !== (int) $actor->id) {
            throw new AuthorizationException($forbiddenMessage);
        }

        if (in_array($booking->status, ['cancelled', 'done'], true)) {
            throw ValidationException::withMessages([
                'booking_id' => ['Tidak dapat membuat reservasi ruangan untuk booking yang sudah selesai atau dibatalkan.'],
            ]);
        }

        $hasExistingReservation = Reservation::query()
            ->where('booking_id', $bookingId)
            ->whereIn('status', ['reserved', 'in_use', 'finished'])
            ->when($ignoreReservationId !== null, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->lockForUpdate()
            ->exists();

        if ($hasExistingReservation) {
            throw ValidationException::withMessages([
                'booking_id' => ['Booking tersebut sudah memiliki reservasi ruangan aktif.'],
            ]);
        }
    }
}
