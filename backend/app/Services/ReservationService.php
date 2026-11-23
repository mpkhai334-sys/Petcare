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
        'reserved'  => ['in_use', 'cancelled'],
        'in_use'    => ['finished', 'cancelled'],
        'finished'  => [],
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
    ): Collection {
        $startStr = $startAt->format('Y-m-d H:i:s');
        $endStr = $endAt->format('Y-m-d H:i:s');

        return Reservation::query()
            ->where('room_id', $roomId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->where('start_at', '<', $endStr)
            ->where('end_at', '>', $startStr)
            ->when($ignoreReservationId !== null, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->orderBy('start_at')
            ->get();
    }

    public function hasConflict(
        int $roomId,
        CarbonInterface $startAt,
        CarbonInterface $endAt,
        ?int $ignoreReservationId = null,
    ): bool {
        return $this->findConflicts($roomId, $startAt, $endAt, $ignoreReservationId)->isNotEmpty();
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
            $this->validateBookingLink(
                $bookingId,
                $actor,
                null,
                'Dokter hanya dapat membuat reservasi ruangan untuk booking miliknya sendiri.',
            );

            $startAt = Carbon::parse($data['start_at']);
            $endAt = Carbon::parse($data['end_at']);

            if ($this->hasConflict($room->id, $startAt, $endAt)) {
                throw ValidationException::withMessages([
                    'start_at' => ['Ruangan sudah direservasi pada rentang waktu tersebut.'],
                ]);
            }

            $reservation = Reservation::create([
                'room_id'    => $room->id,
                'booking_id' => $bookingId,
                'start_at'   => $startAt,
                'end_at'     => $endAt,
                'status'     => 'reserved',
                'notes'      => $data['notes'] ?? null,
            ]);

            return $reservation->refresh();
        });
    }

    public function update(Reservation $reservation, array $data, User $actor): Reservation
    {
        $reservation->loadMissing('booking');
        $this->ensureActorCanManageReservation($reservation, $actor);

        if (! in_array($reservation->status, self::ACTIVE_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => ['Reservasi yang sudah selesai atau dibatalkan tidak dapat diubah.'],
            ]);
        }

        return DB::transaction(function () use ($reservation, $data, $actor): Reservation {
            $roomId = (int) ($data['room_id'] ?? $reservation->room_id);
            $room = Room::whereKey($roomId)->lockForUpdate()->firstOrFail();

            if (! $room->is_active) {
                throw ValidationException::withMessages([
                    'room_id' => ['Ruangan sedang tidak aktif dan tidak dapat direservasi.'],
                ]);
            }

            $bookingId = array_key_exists('booking_id', $data)
                ? ($data['booking_id'] !== null ? (int) $data['booking_id'] : null)
                : ($reservation->booking_id !== null ? (int) $reservation->booking_id : null);

            $this->validateBookingLink(
                $bookingId,
                $actor,
                $reservation->id,
                'Dokter hanya dapat mengubah reservasi ruangan untuk booking miliknya sendiri.',
            );

            $startAt = Carbon::parse($data['start_at'] ?? $reservation->start_at);
            $endAt = Carbon::parse($data['end_at'] ?? $reservation->end_at);

            if (! $endAt->greaterThan($startAt)) {
                throw ValidationException::withMessages([
                    'end_at' => ['Waktu selesai harus lebih besar dari waktu mulai.'],
                ]);
            }

            if ($this->hasConflict($roomId, $startAt, $endAt, $reservation->id)) {
                throw ValidationException::withMessages([
                    'start_at' => ['Ruangan sudah direservasi pada rentang waktu tersebut.'],
                ]);
            }

            $reservation->update([
                'room_id'    => $roomId,
                'booking_id' => $bookingId,
                'start_at'   => $startAt,
                'end_at'     => $endAt,
                'notes'      => array_key_exists('notes', $data) ? $data['notes'] : $reservation->notes,
            ]);

            return $reservation->fresh();
        });
    }

    public function transitionStatus(Reservation $reservation, string $newStatus, User $actor): Reservation
    {
        $reservation->loadMissing('booking');
        $this->ensureActorCanManageReservation($reservation, $actor);

        $allowed = self::ALLOWED_TRANSITIONS[$reservation->status] ?? [];
        if (! in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Transisi status dari '{$reservation->status}' ke '{$newStatus}' tidak diperbolehkan."],
            ]);
        }

        $reservation->update(['status' => $newStatus]);

        return $reservation->fresh();
    }

    private function ensureActorCanManageReservation(Reservation $reservation, User $actor): void
    {
        if (
            $actor->role === 'doctor'
            && $reservation->booking !== null
            && (int) $reservation->booking->doctor_id !== (int) $actor->id
        ) {
            throw new AuthorizationException('Dokter hanya dapat mengubah reservasi ruangan untuk booking miliknya sendiri.');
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

        if ($booking->status === 'cancelled') {
            throw ValidationException::withMessages([
                'booking_id' => ['Tidak dapat membuat reservasi ruangan untuk booking yang sudah dibatalkan.'],
            ]);
        }

        $hasExistingReservation = Reservation::query()
            ->where('booking_id', $bookingId)
            ->whereIn('status', ['reserved', 'in_use', 'finished'])
            ->when($ignoreReservationId !== null, fn ($q) => $q->where('id', '!=', $ignoreReservationId))
            ->exists();

        if ($hasExistingReservation) {
            throw ValidationException::withMessages([
                'booking_id' => ['Booking tersebut sudah memiliki reservasi ruangan aktif.'],
            ]);
        }
    }
}
