<?php

namespace App\Services;

use App\Exceptions\ScheduleConflictException;
use App\Models\Booking;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DoctorScheduleService
{
    private const ACTIVE_BOOKING_STATUSES = ['pending', 'confirmed', 'in_progress'];

    /**
     * @return Collection<int, DoctorSchedule>
     */
    public function listWeeklySchedules(User $doctor): Collection
    {
        $this->assertDoctorUser($doctor);

        return DoctorSchedule::query()
            ->where('doctor_id', $doctor->id)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    public function createWeeklyShift(User $doctor, array $data): DoctorSchedule
    {
        $this->assertDoctorUser($doctor);

        $dayOfWeek = (int) $data['day_of_week'];
        $startTime = $this->normalizeTime($data['start_time']);
        $endTime = $this->normalizeTime($data['end_time']);
        $slotInterval = (int) ($data['slot_interval_minutes'] ?? 30);
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;

        $this->assertValidTimeRange($startTime, $endTime);

        return DB::transaction(function () use ($doctor, $dayOfWeek, $startTime, $endTime, $slotInterval, $isActive): DoctorSchedule {
            $existing = DoctorSchedule::query()
                ->where('doctor_id', $doctor->id)
                ->where('day_of_week', $dayOfWeek)
                ->lockForUpdate()
                ->get();

            foreach ($existing as $shift) {
                if ($this->timesOverlap($startTime, $endTime, $shift->start_time, $shift->end_time)) {
                    throw ValidationException::withMessages([
                        'start_time' => ['Jam shift bentrok dengan jadwal praktik lain pada hari yang sama.'],
                    ]);
                }
            }

            return DoctorSchedule::create([
                'doctor_id' => $doctor->id,
                'day_of_week' => $dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'slot_interval_minutes' => $slotInterval,
                'is_active' => $isActive,
            ])->refresh();
        }, 3);
    }

    public function updateWeeklyShift(DoctorSchedule $schedule, array $data): DoctorSchedule
    {
        return DB::transaction(function () use ($schedule, $data): DoctorSchedule {
            $locked = DoctorSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $newDay = array_key_exists('day_of_week', $data) ? (int) $data['day_of_week'] : (int) $locked->day_of_week;
            $newStart = array_key_exists('start_time', $data)
                ? $this->normalizeTime($data['start_time'])
                : $this->normalizeTime($locked->start_time);
            $newEnd = array_key_exists('end_time', $data)
                ? $this->normalizeTime($data['end_time'])
                : $this->normalizeTime($locked->end_time);
            $newInterval = array_key_exists('slot_interval_minutes', $data)
                ? (int) $data['slot_interval_minutes']
                : (int) $locked->slot_interval_minutes;
            $newActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : (bool) $locked->is_active;

            $this->assertValidTimeRange($newStart, $newEnd);

            $siblings = DoctorSchedule::query()
                ->where('doctor_id', $locked->doctor_id)
                ->where('day_of_week', $newDay)
                ->where('id', '!=', $locked->id)
                ->lockForUpdate()
                ->get();

            foreach ($siblings as $shift) {
                if ($this->timesOverlap($newStart, $newEnd, $shift->start_time, $shift->end_time)) {
                    throw ValidationException::withMessages([
                        'start_time' => ['Jam shift bentrok dengan jadwal praktik lain pada hari yang sama.'],
                    ]);
                }
            }

            // Cek apakah perubahan/penonaktifan shift meninggalkan booking aktif mendatang di luar jadwal
            $oldDay = (int) $locked->day_of_week;
            $affectedDays = array_unique([$oldDay, $newDay]);
            foreach ($affectedDays as $checkDay) {
                $simulatedWindows = DoctorSchedule::query()
                    ->where('doctor_id', $locked->doctor_id)
                    ->where('day_of_week', $checkDay)
                    ->where('id', '!=', $locked->id)
                    ->where('is_active', true)
                    ->get()
                    ->map(fn (DoctorSchedule $s): array => [
                        'start_time' => $this->normalizeTime($s->start_time),
                        'end_time' => $this->normalizeTime($s->end_time),
                    ])
                    ->all();

                if ($checkDay === $newDay && $newActive) {
                    $simulatedWindows[] = ['start_time' => $newStart, 'end_time' => $newEnd];
                }

                $conflicts = $this->countFutureWeeklyConflicts((int) $locked->doctor_id, $checkDay, $simulatedWindows);
                if ($conflicts > 0) {
                    throw new ScheduleConflictException(
                        "Tidak dapat mengubah shift karena masih terdapat {$conflicts} booking aktif mendatang di luar jam jadwal baru.",
                        $conflicts,
                    );
                }
            }

            $locked->update([
                'day_of_week' => $newDay,
                'start_time' => $newStart,
                'end_time' => $newEnd,
                'slot_interval_minutes' => $newInterval,
                'is_active' => $newActive,
            ]);

            return $locked->fresh();
        }, 3);
    }

    public function deleteWeeklyShift(DoctorSchedule $schedule): void
    {
        DB::transaction(function () use ($schedule): void {
            $locked = DoctorSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $remainingWindows = DoctorSchedule::query()
                ->where('doctor_id', $locked->doctor_id)
                ->where('day_of_week', $locked->day_of_week)
                ->where('id', '!=', $locked->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->map(fn (DoctorSchedule $s): array => [
                    'start_time' => $this->normalizeTime($s->start_time),
                    'end_time' => $this->normalizeTime($s->end_time),
                ])
                ->all();

            $conflicts = $this->countFutureWeeklyConflicts((int) $locked->doctor_id, (int) $locked->day_of_week, $remainingWindows);
            if ($conflicts > 0) {
                throw new ScheduleConflictException(
                    "Shift tidak dapat dihapus karena masih terdapat {$conflicts} booking aktif mendatang pada jam tersebut.",
                    $conflicts,
                );
            }

            $locked->delete();
        }, 3);
    }

    public function createOverride(User $actor, array $data): DoctorScheduleOverride
    {
        $targetDoctorId = $actor->isDoctor()
            ? (int) ($data['doctor_id'] ?? $actor->id)
            : (int) ($data['doctor_id'] ?? 0);

        if ($actor->isDoctor() && $targetDoctorId !== (int) $actor->id) {
            throw new AuthorizationException('Dokter hanya dapat mengajukan izin perubahan jadwal untuk dirinya sendiri.');
        }

        if ($targetDoctorId <= 0) {
            throw ValidationException::withMessages([
                'doctor_id' => ['Dokter wajib dipilih.'],
            ]);
        }

        $doctor = User::whereKey($targetDoctorId)->where('role', 'doctor')->first();
        if (! $doctor) {
            throw ValidationException::withMessages([
                'doctor_id' => ['Data dokter tidak valid.'],
            ]);
        }

        $date = Carbon::parse($data['date'])->format('Y-m-d');
        $type = (string) $data['type'];
        $startTime = $type === 'custom_hours' ? $this->normalizeTime($data['start_time']) : null;
        $endTime = $type === 'custom_hours' ? $this->normalizeTime($data['end_time']) : null;

        if ($type === 'custom_hours') {
            $this->assertValidTimeRange((string) $startTime, (string) $endTime);
        }

        return DB::transaction(function () use ($actor, $doctor, $date, $type, $startTime, $endTime, $data): DoctorScheduleOverride {
            $isAdmin = $actor->isAdmin();

            if (! $isAdmin) {
                $existingPending = DoctorScheduleOverride::query()
                    ->where('doctor_id', $doctor->id)
                    ->where('status', 'pending');
                $this->applyDateEquals($existingPending, 'date', $date);

                if ($existingPending->lockForUpdate()->exists()) {
                    throw ValidationException::withMessages([
                        'date' => ['Anda sudah memiliki pengajuan izin yang masih menunggu persetujuan pada tanggal tersebut.'],
                    ]);
                }

                return DoctorScheduleOverride::create([
                    'doctor_id' => $doctor->id,
                    'date' => $date,
                    'type' => $type,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'reason' => trim((string) $data['reason']),
                    'status' => 'pending',
                    'requested_by' => $actor->id,
                ])->fresh(['doctor', 'requester', 'reviewer']);
            }

            // Admin langsung menetapkan override -> cek konflik booking aktif pada tanggal tsb
            $conflicts = $this->countDateConflicts((int) $doctor->id, $date, $type, $startTime, $endTime);
            if ($conflicts > 0) {
                throw new ScheduleConflictException(
                    "Tidak dapat menerapkan perubahan jadwal karena dokter masih memiliki {$conflicts} booking aktif pada tanggal {$date}. Selesaikan atau batalkan booking terkait terlebih dahulu.",
                    $conflicts,
                );
            }

            // Ganti override approved sebelumnya di tanggal yang sama jika ada
            $existingApprovedQuery = DoctorScheduleOverride::query()
                ->where('doctor_id', $doctor->id)
                ->where('status', 'approved');
            $this->applyDateEquals($existingApprovedQuery, 'date', $date);
            $existingApprovedQuery->lockForUpdate()->delete();

            return DoctorScheduleOverride::create([
                'doctor_id' => $doctor->id,
                'date' => $date,
                'type' => $type,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'reason' => trim((string) $data['reason']),
                'status' => 'approved',
                'requested_by' => $actor->id,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => 'Ditetapkan langsung oleh admin.',
            ])->fresh(['doctor', 'requester', 'reviewer']);
        }, 3);
    }

    public function reviewOverride(
        DoctorScheduleOverride $override,
        User $admin,
        string $decision,
        ?string $reviewNotes = null,
    ): DoctorScheduleOverride {
        return DB::transaction(function () use ($override, $admin, $decision, $reviewNotes): DoctorScheduleOverride {
            $locked = DoctorScheduleOverride::whereKey($override->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw new ScheduleConflictException('Pengajuan izin ini sudah diproses sebelumnya.');
            }

            $dateStr = $locked->date->format('Y-m-d');

            if ($decision === 'approved') {
                $conflicts = $this->countDateConflicts(
                    (int) $locked->doctor_id,
                    $dateStr,
                    $locked->type,
                    $locked->start_time ? $this->normalizeTime($locked->start_time) : null,
                    $locked->end_time ? $this->normalizeTime($locked->end_time) : null,
                );

                if ($conflicts > 0) {
                    throw new ScheduleConflictException(
                        "Tidak dapat menyetujui izin karena dokter masih memiliki {$conflicts} booking aktif pada tanggal {$dateStr}. Selesaikan atau batalkan booking terkait terlebih dahulu.",
                        $conflicts,
                    );
                }

                // Hapus override approved lama di tanggal yang sama bila ada
                $existingApprovedQuery = DoctorScheduleOverride::query()
                    ->where('doctor_id', $locked->doctor_id)
                    ->where('status', 'approved')
                    ->where('id', '!=', $locked->id);
                $this->applyDateEquals($existingApprovedQuery, 'date', $dateStr);
                $existingApprovedQuery->lockForUpdate()->delete();
            }

            $locked->update([
                'status' => $decision,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes !== null && trim($reviewNotes) !== '' ? trim($reviewNotes) : null,
            ]);

            return $locked->fresh(['doctor', 'requester', 'reviewer']);
        }, 3);
    }

    public function deleteOverride(DoctorScheduleOverride $override, User $actor): void
    {
        DB::transaction(function () use ($override, $actor): void {
            $locked = DoctorScheduleOverride::whereKey($override->id)->lockForUpdate()->firstOrFail();

            if ($actor->isDoctor()) {
                if ((int) $locked->doctor_id !== (int) $actor->id) {
                    throw new AuthorizationException('Anda hanya dapat membatalkan pengajuan izin milik Anda sendiri.');
                }

                if ($locked->status !== 'pending') {
                    throw new ScheduleConflictException('Hanya pengajuan izin berstatus menunggu yang dapat dibatalkan oleh dokter.');
                }
            } elseif ($locked->status === 'approved' && $locked->type === 'custom_hours') {
                // Pastikan menghapus jam khusus tidak meninggalkan booking aktif di luar jadwal rutin
                $dateStr = $locked->date->format('Y-m-d');
                $dayOfWeek = Carbon::parse($dateStr)->dayOfWeekIso;
                $weeklyWindows = DoctorSchedule::query()
                    ->where('doctor_id', $locked->doctor_id)
                    ->where('day_of_week', $dayOfWeek)
                    ->where('is_active', true)
                    ->get()
                    ->map(fn (DoctorSchedule $s): array => [
                        'start_time' => $this->normalizeTime($s->start_time),
                        'end_time' => $this->normalizeTime($s->end_time),
                    ])
                    ->all();

                $bookingsQuery = Booking::query()
                    ->where('doctor_id', $locked->doctor_id)
                    ->whereIn('status', self::ACTIVE_BOOKING_STATUSES);
                $this->applyDateEquals($bookingsQuery, 'booking_date', $dateStr);

                $conflicts = $bookingsQuery->lockForUpdate()->get()
                    ->filter(fn (Booking $b): bool => ! $this->fitsAnyWindow(
                        $this->normalizeTime($b->start_time),
                        $this->normalizeTime($b->end_time),
                        $weeklyWindows,
                    ))
                    ->count();

                if ($conflicts > 0) {
                    throw new ScheduleConflictException(
                        "Tidak dapat menghapus jam khusus karena masih terdapat {$conflicts} booking aktif pada tanggal {$dateStr} di luar jadwal rutin.",
                        $conflicts,
                    );
                }
            }

            $locked->delete();
        }, 3);
    }

    /**
     * @return array{
     *     source: string,
     *     reason: string|null,
     *     day_of_week: int,
     *     day_label: string,
     *     windows: list<array{start_time: string, end_time: string, slot_interval_minutes: int}>
     * }
     */
    public function getEffectiveWindowsForDate(int $doctorId, string $date): array
    {
        $parsedDate = Carbon::parse($date);
        $dateStr = $parsedDate->format('Y-m-d');
        $dayOfWeek = $parsedDate->dayOfWeekIso;
        $dayLabel = DoctorSchedule::DAY_LABELS[$dayOfWeek] ?? (string) $dayOfWeek;

        $overrideQuery = DoctorScheduleOverride::query()
            ->where('doctor_id', $doctorId)
            ->where('status', 'approved');
        $this->applyDateEquals($overrideQuery, 'date', $dateStr);
        $override = $overrideQuery->latest('id')->first();

        if ($override !== null) {
            if ($override->type === 'off') {
                return [
                    'source' => 'override_off',
                    'reason' => $override->reason,
                    'day_of_week' => $dayOfWeek,
                    'day_label' => $dayLabel,
                    'windows' => [],
                ];
            }

            return [
                'source' => 'override_custom',
                'reason' => $override->reason,
                'day_of_week' => $dayOfWeek,
                'day_label' => $dayLabel,
                'windows' => [
                    [
                        'start_time' => $this->normalizeTime((string) $override->start_time),
                        'end_time' => $this->normalizeTime((string) $override->end_time),
                        'slot_interval_minutes' => 30,
                    ],
                ],
            ];
        }

        $weeklyShifts = DoctorSchedule::query()
            ->where('doctor_id', $doctorId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get()
            ->map(fn (DoctorSchedule $shift): array => [
                'start_time' => $this->normalizeTime($shift->start_time),
                'end_time' => $this->normalizeTime($shift->end_time),
                'slot_interval_minutes' => (int) $shift->slot_interval_minutes,
            ])
            ->values()
            ->all();

        return [
            'source' => 'weekly',
            'reason' => null,
            'day_of_week' => $dayOfWeek,
            'day_label' => $dayLabel,
            'windows' => $weeklyShifts,
        ];
    }

    /**
     * @return array{allowed: bool, message: string|null}
     */
    public function isWithinSchedule(int $doctorId, string $date, string $startTime, string $endTime): array
    {
        $effective = $this->getEffectiveWindowsForDate($doctorId, $date);
        $normalizedStart = $this->normalizeTime($startTime);
        $normalizedEnd = $this->normalizeTime($endTime);

        if ($effective['windows'] === []) {
            if ($effective['source'] === 'override_off') {
                $reasonText = $effective['reason'] ? " ({$effective['reason']})" : '';

                return [
                    'allowed' => false,
                    'message' => "Dokter sedang izin/libur pada tanggal tersebut{$reasonText}. Silakan pilih tanggal atau dokter lain.",
                ];
            }

            return [
                'allowed' => false,
                'message' => "Dokter tidak memiliki jadwal praktik pada hari {$effective['day_label']}. Silakan pilih hari atau dokter lain.",
            ];
        }

        if ($this->fitsAnyWindow($normalizedStart, $normalizedEnd, $effective['windows'])) {
            return ['allowed' => true, 'message' => null];
        }

        $hoursList = collect($effective['windows'])
            ->map(fn (array $w): string => substr($w['start_time'], 0, 5).'–'.substr($w['end_time'], 0, 5))
            ->implode(', ');

        return [
            'allowed' => false,
            'message' => "Jam booking berada di luar jam praktik dokter pada hari {$effective['day_label']} ({$hoursList}).",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getAvailableSlots(
        User $doctor,
        string $date,
        ?Service $service = null,
        bool $markPastUnavailable = true,
    ): array {
        $this->assertDoctorUser($doctor);

        $dateStr = Carbon::parse($date)->format('Y-m-d');
        $effective = $this->getEffectiveWindowsForDate((int) $doctor->id, $dateStr);
        $durationMinutes = max(1, (int) ($service?->duration_minutes ?? 30));

        $bookingsQuery = Booking::query()
            ->where('doctor_id', $doctor->id)
            ->where('status', '!=', 'cancelled');
        $this->applyDateEquals($bookingsQuery, 'booking_date', $dateStr);

        $existingBookings = $bookingsQuery
            ->get(['start_time', 'end_time'])
            ->map(fn (Booking $b): array => [
                'start_time' => $this->normalizeTime($b->start_time),
                'end_time' => $this->normalizeTime($b->end_time),
            ])
            ->all();

        $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
        $nowInTz = now($appTimezone);
        $isToday = $dateStr === $nowInTz->format('Y-m-d');
        $isPastDate = $dateStr < $nowInTz->format('Y-m-d');

        $slots = [];
        foreach ($effective['windows'] as $window) {
            $interval = max(5, (int) ($window['slot_interval_minutes'] ?? 30));
            $windowStart = Carbon::createFromFormat('Y-m-d H:i:s', $dateStr.' '.$window['start_time'], $appTimezone);
            $windowEnd = Carbon::createFromFormat('Y-m-d H:i:s', $dateStr.' '.$window['end_time'], $appTimezone);

            $cursor = $windowStart->copy();
            while ($cursor->copy()->addMinutes($durationMinutes)->lessThanOrEqualTo($windowEnd)) {
                $slotEnd = $cursor->copy()->addMinutes($durationMinutes);
                $slotStartStr = $cursor->format('H:i:s');
                $slotEndStr = $slotEnd->format('H:i:s');

                $isPast = $markPastUnavailable && ($isPastDate || ($isToday && $cursor->lessThanOrEqualTo($nowInTz)));
                $isBooked = false;
                foreach ($existingBookings as $booking) {
                    if ($this->timesOverlap($slotStartStr, $slotEndStr, $booking['start_time'], $booking['end_time'])) {
                        $isBooked = true;
                        break;
                    }
                }

                $reason = $isBooked ? 'booked' : ($isPast ? 'past' : 'available');
                $slots[] = [
                    'start_time' => $cursor->format('H:i'),
                    'end_time' => $slotEnd->format('H:i'),
                    'available' => $reason === 'available',
                    'reason' => $reason,
                ];

                $cursor->addMinutes($interval);
            }
        }

        $weeklySummary = DoctorSchedule::query()
            ->where('doctor_id', $doctor->id)
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week')
            ->map(function (Collection $dayShifts, int $day): array {
                return [
                    'day_of_week' => $day,
                    'day_label' => DoctorSchedule::DAY_LABELS[$day] ?? (string) $day,
                    'hours' => $dayShifts
                        ->map(fn (DoctorSchedule $s): string => substr($s->start_time, 0, 5).'–'.substr($s->end_time, 0, 5))
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'doctor' => [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'specialization' => $doctor->specialization,
            ],
            'date' => $dateStr,
            'day_of_week' => $effective['day_of_week'],
            'day_label' => $effective['day_label'],
            'duration_minutes' => $durationMinutes,
            'source' => $effective['source'],
            'override_reason' => $effective['reason'],
            'windows' => array_map(static fn (array $w): array => [
                'start_time' => substr($w['start_time'], 0, 5),
                'end_time' => substr($w['end_time'], 0, 5),
            ], $effective['windows']),
            'slots' => $slots,
            'weekly_summary' => $weeklySummary,
        ];
    }

    private function assertDoctorUser(User $user): void
    {
        if ($user->role !== 'doctor') {
            throw ValidationException::withMessages([
                'doctor_id' => ['Pengguna yang dipilih bukan dokter hewan.'],
            ]);
        }
    }

    private function assertValidTimeRange(string $startTime, string $endTime): void
    {
        if ($startTime >= $endTime) {
            throw ValidationException::withMessages([
                'end_time' => ['Jam selesai harus lebih besar dari jam mulai.'],
            ]);
        }
    }

    private function normalizeTime(string $time): string
    {
        return Carbon::createFromTimeString($time)->format('H:i:s');
    }

    private function timesOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        return $this->normalizeTime($startA) < $this->normalizeTime($endB)
            && $this->normalizeTime($endA) > $this->normalizeTime($startB);
    }

    /**
     * @param  list<array{start_time: string, end_time: string}>  $windows
     */
    private function fitsAnyWindow(string $startTime, string $endTime, array $windows): bool
    {
        foreach ($windows as $window) {
            if ($startTime >= $window['start_time'] && $endTime <= $window['end_time']) {
                return true;
            }
        }

        return false;
    }

    private function countDateConflicts(
        int $doctorId,
        string $date,
        string $type,
        ?string $startTime,
        ?string $endTime,
    ): int {
        $bookingsQuery = Booking::query()
            ->where('doctor_id', $doctorId)
            ->whereIn('status', self::ACTIVE_BOOKING_STATUSES);
        $this->applyDateEquals($bookingsQuery, 'booking_date', $date);

        $bookings = $bookingsQuery->lockForUpdate()->get(['id', 'start_time', 'end_time']);
        if ($bookings->isEmpty()) {
            return 0;
        }

        if ($type === 'off') {
            return $bookings->count();
        }

        $windows = [
            [
                'start_time' => (string) $startTime,
                'end_time' => (string) $endTime,
            ],
        ];

        return $bookings
            ->filter(fn (Booking $b): bool => ! $this->fitsAnyWindow(
                $this->normalizeTime($b->start_time),
                $this->normalizeTime($b->end_time),
                $windows,
            ))
            ->count();
    }

    /**
     * @param  list<array{start_time: string, end_time: string}>  $simulatedWindows
     */
    private function countFutureWeeklyConflicts(int $doctorId, int $dayOfWeek, array $simulatedWindows): int
    {
        $today = Carbon::today((string) config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');

        $bookings = Booking::query()
            ->where('doctor_id', $doctorId)
            ->whereIn('status', self::ACTIVE_BOOKING_STATUSES)
            ->where('booking_date', '>=', $today)
            ->lockForUpdate()
            ->get(['id', 'booking_date', 'start_time', 'end_time']);

        if ($bookings->isEmpty()) {
            return 0;
        }

        $approvedOverrideDates = DoctorScheduleOverride::query()
            ->where('doctor_id', $doctorId)
            ->where('status', 'approved')
            ->where('date', '>=', $today)
            ->pluck('date')
            ->map(static fn ($d): string => Carbon::parse($d)->format('Y-m-d'))
            ->flip()
            ->all();

        $conflicts = 0;
        foreach ($bookings as $booking) {
            $dateStr = Carbon::parse($booking->booking_date)->format('Y-m-d');
            if (Carbon::parse($dateStr)->dayOfWeekIso !== $dayOfWeek) {
                continue;
            }
            if (isset($approvedOverrideDates[$dateStr])) {
                continue;
            }

            if (! $this->fitsAnyWindow(
                $this->normalizeTime($booking->start_time),
                $this->normalizeTime($booking->end_time),
                $simulatedWindows,
            )) {
                $conflicts++;
            }
        }

        return $conflicts;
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
