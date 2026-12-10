<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\MedicalRecord;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    private const BOOKING_STATUSES = [
        'pending',
        'confirmed',
        'in_progress',
        'done',
        'cancelled',
    ];

    private const PET_SPECIES = [
        'dog',
        'cat',
        'other',
    ];

    /**
     * @return array<string, mixed>
     */
    public function getSummary(
        User $actor,
        ?string $date = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $doctorId = null,
    ): array {
        $scopedDoctorId = $this->resolveScopedDoctorId($actor, $doctorId);
        $scope = $this->resolveScopeLabel($actor, $scopedDoctorId);

        $today = $date !== null
            ? Carbon::createFromFormat('Y-m-d', $date)->startOfDay()
            : Carbon::today();
        $todayStr = $today->format('Y-m-d');

        $monthStart = $today->copy()->startOfMonth()->format('Y-m-d');
        $monthEnd = $today->copy()->endOfMonth()->format('Y-m-d');

        $prevMonthAnchor = $today->copy()->startOfMonth()->subMonthNoOverflow();
        $prevMonthStart = $prevMonthAnchor->copy()->startOfMonth()->format('Y-m-d');
        $prevMonthEnd = $prevMonthAnchor->copy()->endOfMonth()->format('Y-m-d');

        $periodFrom = $dateFrom
            ?? ($dateTo !== null
                ? Carbon::createFromFormat('Y-m-d', $dateTo)->startOfMonth()->format('Y-m-d')
                : $monthStart);
        $periodTo = $dateTo ?? ($dateFrom !== null ? ($dateFrom > $todayStr ? $dateFrom : $todayStr) : $monthEnd);

        $baseBookings = fn (): Builder => Booking::query()
            ->when($scopedDoctorId !== null, fn (Builder $q) => $q->where('doctor_id', $scopedDoctorId));

        $statusRaw = $this->applyDateRange($baseBookings(), 'bookings.booking_date', $periodFrom, $periodTo)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = [];
        foreach (self::BOOKING_STATUSES as $status) {
            $byStatus[$status] = (int) ($statusRaw[$status] ?? 0);
        }

        $todayBookingsCount = $this->applyDateEquals($baseBookings(), 'bookings.booking_date', $todayStr)
            ->count();

        $currentMonthCount = $this->applyDateRange($baseBookings(), 'bookings.booking_date', $monthStart, $monthEnd)
            ->count();

        $completedCurrentMonth = $this->applyDateRange($baseBookings(), 'bookings.booking_date', $monthStart, $monthEnd)
            ->where('status', 'done')
            ->count();

        $previousMonthCount = $this->applyDateRange($baseBookings(), 'bookings.booking_date', $prevMonthStart, $prevMonthEnd)
            ->count();

        $growth = $previousMonthCount > 0
            ? round((($currentMonthCount - $previousMonthCount) / $previousMonthCount) * 100, 2)
            : ($currentMonthCount > 0 ? 100.0 : 0.0);

        $periodRevenue = (float) ($this->applyDateRange(
            $baseBookings()->join('services', 'bookings.service_id', '=', 'services.id')->where('bookings.status', 'done'),
            'bookings.booking_date',
            $periodFrom,
            $periodTo,
        )->selectRaw('COALESCE(SUM(COALESCE(bookings.price, services.price)), 0) as total_revenue')->value('total_revenue') ?? 0);

        $todayRevenue = (float) ($this->applyDateEquals(
            $baseBookings()->join('services', 'bookings.service_id', '=', 'services.id')->where('bookings.status', 'done'),
            'bookings.booking_date',
            $todayStr,
        )->selectRaw('COALESCE(SUM(COALESCE(bookings.price, services.price)), 0) as total_revenue')->value('total_revenue') ?? 0);

        $totalOwners = $scopedDoctorId === null
            ? Owner::count()
            : (int) Booking::where('doctor_id', $scopedDoctorId)->where('status', '!=', 'cancelled')->distinct()->count('owner_id');

        $totalPets = $scopedDoctorId === null
            ? Pet::count()
            : (int) Booking::where('doctor_id', $scopedDoctorId)->where('status', '!=', 'cancelled')->distinct()->count('pet_id');

        $activeDoctors = User::where('role', 'doctor')
            ->where('is_active', true)
            ->when($scopedDoctorId !== null, fn (Builder $q) => $q->whereKey($scopedDoctorId))
            ->count();

        $activeReservations = Reservation::query()
            ->whereIn('status', ['reserved', 'in_use'])
            ->when(
                $scopedDoctorId !== null,
                fn (Builder $q) => $q->whereHas('booking', fn (Builder $b) => $b->where('doctor_id', $scopedDoctorId)),
            )
            ->count();

        $periodFromStart = Carbon::createFromFormat('Y-m-d', $periodFrom)->startOfDay()->format('Y-m-d H:i:s');
        $periodToEnd = Carbon::createFromFormat('Y-m-d', $periodTo)->endOfDay()->format('Y-m-d H:i:s');

        $medicalRecordsPeriod = MedicalRecord::query()
            ->when($scopedDoctorId !== null, fn (Builder $q) => $q->where('doctor_id', $scopedDoctorId))
            ->where('created_at', '>=', $periodFromStart)
            ->where('created_at', '<=', $periodToEnd)
            ->count();

        $upcomingFollowUpsQuery = MedicalRecord::query()
            ->when($scopedDoctorId !== null, fn (Builder $q) => $q->where('doctor_id', $scopedDoctorId))
            ->whereNotNull('follow_up_date');
        $this->applyDateRange($upcomingFollowUpsQuery, 'follow_up_date', $todayStr, null);
        $upcomingFollowUps = $upcomingFollowUpsQuery->count();

        return [
            'scope' => $scope,
            'reference_date' => $todayStr,
            'period' => [
                'from' => $periodFrom,
                'to' => $periodTo,
            ],
            'totals' => [
                'total_owners' => $totalOwners,
                'total_pets' => $totalPets,
                'active_doctors' => $activeDoctors,
                'active_rooms' => Room::where('is_active', true)->count(),
                'active_services' => Service::where('is_active', true)->count(),
            ],
            'bookings' => [
                'today' => $todayBookingsCount,
                'period_total' => array_sum($byStatus),
                'by_status' => $byStatus,
                'current_month' => $currentMonthCount,
                'completed_current_month' => $completedCurrentMonth,
                'previous_month' => $previousMonthCount,
                'month_over_month_growth' => $growth,
            ],
            'revenue' => [
                'period_completed' => round($periodRevenue, 2),
                'today_completed' => round($todayRevenue, 2),
            ],
            'operations' => [
                'active_room_reservations' => $activeReservations,
                'medical_records_period' => $medicalRecordsPeriod,
                'upcoming_follow_ups' => $upcomingFollowUps,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTopTreatments(
        User $actor,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $limit = 5,
        bool $includeCancelled = false,
        ?int $doctorId = null,
    ): array {
        $scopedDoctorId = $this->resolveScopedDoctorId($actor, $doctorId);
        $limit = min(max($limit, 1), 20);

        $baseQuery = Booking::query()
            ->join('services', 'bookings.service_id', '=', 'services.id')
            ->when($scopedDoctorId !== null, fn (Builder $q) => $q->where('bookings.doctor_id', $scopedDoctorId))
            ->when(! $includeCancelled, fn (Builder $q) => $q->where('bookings.status', '!=', 'cancelled'));

        if ($dateFrom !== null || $dateTo !== null) {
            $baseQuery = $this->applyDateRange($baseQuery, 'bookings.booking_date', $dateFrom, $dateTo);
        }

        $totalBookings = (clone $baseQuery)->count();

        $aggregated = $baseQuery
            ->select([
                'bookings.service_id',
                'services.name as service_name',
                'services.category as service_category',
                'services.price as service_price',
                DB::raw('COUNT(*) as bookings_count'),
                DB::raw("SUM(CASE WHEN bookings.status = 'done' THEN 1 ELSE 0 END) as completed_count"),
                DB::raw("SUM(CASE WHEN bookings.status = 'done' THEN COALESCE(bookings.price, services.price) ELSE 0 END) as estimated_revenue"),
            ])
            ->groupBy('bookings.service_id', 'services.name', 'services.category', 'services.price')
            ->orderByDesc('bookings_count')
            ->orderByDesc('estimated_revenue')
            ->orderBy('services.name')
            ->limit($limit)
            ->get();

        $items = $aggregated->map(function ($row) use ($totalBookings): array {
            $bookingsCount = (int) $row->bookings_count;

            return [
                'service_id' => (int) $row->service_id,
                'name' => $row->service_name,
                'category' => $row->service_category,
                'unit_price' => (float) $row->service_price,
                'bookings_count' => $bookingsCount,
                'completed_count' => (int) $row->completed_count,
                'estimated_revenue' => round((float) $row->estimated_revenue, 2),
                'percentage' => $totalBookings > 0
                    ? round(($bookingsCount / $totalBookings) * 100, 2)
                    : 0.0,
            ];
        })->values()->all();

        return [
            'scope' => $this->resolveScopeLabel($actor, $scopedDoctorId),
            'total_bookings' => $totalBookings,
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSchedule(
        User $actor,
        ?string $date = null,
        ?int $doctorId = null,
    ): array {
        $scopedDoctorId = $this->resolveScopedDoctorId($actor, $doctorId);
        $targetDate = $date !== null
            ? Carbon::createFromFormat('Y-m-d', $date)->startOfDay()
            : Carbon::today();
        $dateStr = $targetDate->format('Y-m-d');

        $doctors = User::query()
            ->where('role', 'doctor')
            ->when(
                $scopedDoctorId !== null,
                fn (Builder $q) => $q->whereKey($scopedDoctorId),
                fn (Builder $q) => $q->where('is_active', true),
            )
            ->orderBy('name')
            ->get();

        $doctorIds = $doctors->pluck('id')->all();

        if (empty($doctorIds)) {
            $bookingsByDoctor = collect();
        } else {
            $bookingsQuery = Booking::query()
                ->whereIn('doctor_id', $doctorIds)
                ->with(['pet', 'owner', 'service', 'reservation.room'])
                ->orderBy('start_time');
            $this->applyDateEquals($bookingsQuery, 'booking_date', $dateStr);
            $bookingsByDoctor = $bookingsQuery->get()->groupBy('doctor_id');
        }

        $staffSchedules = $doctors->map(function (User $doctor) use ($bookingsByDoctor): array {
            $doctorBookings = $bookingsByDoctor->get($doctor->id, collect());

            return [
                'doctor' => [
                    'id' => $doctor->id,
                    'name' => $doctor->name,
                    'email' => $doctor->email,
                    'specialization' => $doctor->specialization,
                    'is_active' => (bool) $doctor->is_active,
                ],
                'total_bookings' => $doctorBookings->count(),
                'bookings' => $doctorBookings->map(fn (Booking $booking): array => [
                    'id' => $booking->id,
                    'code' => $booking->code,
                    'booking_date' => $booking->booking_date?->format('Y-m-d'),
                    'start_time' => $booking->start_time,
                    'end_time' => $booking->end_time,
                    'status' => $booking->status,
                    'complaint' => $booking->complaint,
                    'pet' => $booking->pet ? [
                        'id' => $booking->pet->id,
                        'name' => $booking->pet->name,
                        'species' => $booking->pet->species,
                    ] : null,
                    'owner' => $booking->owner ? [
                        'id' => $booking->owner->id,
                        'name' => $booking->owner->name,
                        'phone' => $booking->owner->phone,
                    ] : null,
                    'service' => $booking->service ? [
                        'id' => $booking->service->id,
                        'name' => $booking->service->name,
                        'duration_minutes' => (int) $booking->service->duration_minutes,
                    ] : null,
                    'room' => $booking->reservation?->room ? [
                        'id' => $booking->reservation->room->id,
                        'name' => $booking->reservation->room->name,
                        'type' => $booking->reservation->room->type,
                    ] : null,
                ])->values()->all(),
            ];
        })->values()->all();

        $dayStart = $targetDate->copy()->startOfDay()->format('Y-m-d H:i:s');
        $nextDayStart = $targetDate->copy()->addDay()->startOfDay()->format('Y-m-d H:i:s');

        $roomReservations = Reservation::query()
            ->whereIn('status', ['reserved', 'in_use'])
            ->where('start_at', '<', $nextDayStart)
            ->where('end_at', '>', $dayStart)
            ->when(
                $scopedDoctorId !== null,
                fn (Builder $q) => $q->whereHas('booking', fn (Builder $b) => $b->where('doctor_id', $scopedDoctorId)),
            )
            ->with(['room', 'booking.pet', 'booking.doctor'])
            ->orderBy('start_at')
            ->get()
            ->map(fn (Reservation $reservation): array => [
                'id' => $reservation->id,
                'room_id' => $reservation->room_id,
                'booking_id' => $reservation->booking_id,
                'start_at' => $reservation->start_at?->toISOString(),
                'end_at' => $reservation->end_at?->toISOString(),
                'status' => $reservation->status,
                'notes' => $reservation->notes,
                'room' => $reservation->room ? [
                    'id' => $reservation->room->id,
                    'name' => $reservation->room->name,
                    'type' => $reservation->room->type,
                ] : null,
                'booking' => $reservation->booking ? [
                    'id' => $reservation->booking->id,
                    'code' => $reservation->booking->code,
                    'status' => $reservation->booking->status,
                    'pet' => $reservation->booking->pet ? [
                        'id' => $reservation->booking->pet->id,
                        'name' => $reservation->booking->pet->name,
                    ] : null,
                    'doctor' => $reservation->booking->doctor ? [
                        'id' => $reservation->booking->doctor->id,
                        'name' => $reservation->booking->doctor->name,
                    ] : null,
                ] : null,
            ])
            ->values()
            ->all();

        return [
            'date' => $dateStr,
            'scope' => $this->resolveScopeLabel($actor, $scopedDoctorId),
            'staff_schedules' => $staffSchedules,
            'room_reservations' => $roomReservations,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getVisitsTrend(
        User $actor,
        string $period = 'monthly',
        int $months = 6,
        int $days = 14,
        ?int $doctorId = null,
    ): array {
        $scopedDoctorId = $this->resolveScopedDoctorId($actor, $doctorId);
        $months = min(max($months, 1), 12);
        $days = min(max($days, 1), 60);

        $buckets = [];

        if ($period === 'daily') {
            $end = Carbon::today();
            $start = $end->copy()->subDays($days - 1);

            for ($i = 0; $i < $days; $i++) {
                $cursor = $start->copy()->addDays($i);
                $key = $cursor->format('Y-m-d');
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $cursor->format('d M'),
                    'total' => 0,
                    'completed' => 0,
                    'cancelled' => 0,
                    'revenue' => 0.0,
                ];
            }
        } else {
            $period = 'monthly';
            $end = Carbon::today()->endOfMonth();
            $start = Carbon::today()->startOfMonth()->subMonths($months - 1);

            for ($i = 0; $i < $months; $i++) {
                $cursor = $start->copy()->addMonthsNoOverflow($i);
                $key = $cursor->format('Y-m');
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $cursor->format('M Y'),
                    'total' => 0,
                    'completed' => 0,
                    'cancelled' => 0,
                    'revenue' => 0.0,
                ];
            }
        }

        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');
        $isSqlite = DB::getDriverName() === 'sqlite';
        $dateExpr = $isSqlite ? 'DATE(bookings.booking_date)' : 'bookings.booking_date';

        $trendQuery = DB::table('bookings')
            ->join('services', 'bookings.service_id', '=', 'services.id')
            ->when($scopedDoctorId !== null, fn ($q) => $q->where('bookings.doctor_id', $scopedDoctorId));

        if ($isSqlite) {
            $trendQuery->whereDate('bookings.booking_date', '>=', $startStr)
                ->whereDate('bookings.booking_date', '<=', $endStr);
        } else {
            $trendQuery->where('bookings.booking_date', '>=', $startStr)
                ->where('bookings.booking_date', '<=', $endStr);
        }

        $rows = $trendQuery
            ->selectRaw("
                {$dateExpr} as bucket_date,
                COUNT(*) as total_count,
                SUM(CASE WHEN bookings.status = 'done' THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN bookings.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                SUM(CASE WHEN bookings.status = 'done' THEN COALESCE(bookings.price, services.price) ELSE 0 END) as revenue_sum
            ")
            ->groupBy(DB::raw($dateExpr))
            ->get();

        $keyFormat = $period === 'daily' ? 'Y-m-d' : 'Y-m';

        foreach ($rows as $row) {
            $bucketKey = Carbon::parse((string) $row->bucket_date)->format($keyFormat);
            if (! isset($buckets[$bucketKey])) {
                continue;
            }

            $buckets[$bucketKey]['total'] += (int) $row->total_count;
            $buckets[$bucketKey]['completed'] += (int) $row->completed_count;
            $buckets[$bucketKey]['cancelled'] += (int) $row->cancelled_count;
            $buckets[$bucketKey]['revenue'] += (float) $row->revenue_sum;
        }

        $items = array_map(function (array $bucket): array {
            $bucket['revenue'] = round($bucket['revenue'], 2);

            return $bucket;
        }, array_values($buckets));

        return [
            'scope' => $this->resolveScopeLabel($actor, $scopedDoctorId),
            'period' => $period,
            'range' => [
                'from' => $startStr,
                'to' => $endStr,
            ],
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSpeciesDistribution(User $actor, ?int $doctorId = null): array
    {
        $scopedDoctorId = $this->resolveScopedDoctorId($actor, $doctorId);

        $counts = Pet::query()
            ->when(
                $scopedDoctorId !== null,
                fn (Builder $q) => $q->whereHas(
                    'bookings',
                    fn (Builder $b) => $b->where('doctor_id', $scopedDoctorId)->where('status', '!=', 'cancelled'),
                ),
            )
            ->select('species', DB::raw('COUNT(*) as total'))
            ->groupBy('species')
            ->pluck('total', 'species');

        $totalPets = (int) $counts->sum();
        $items = [];

        foreach (self::PET_SPECIES as $species) {
            $count = (int) ($counts[$species] ?? 0);
            $items[] = [
                'species' => $species,
                'count' => $count,
                'percentage' => $totalPets > 0 ? round(($count / $totalPets) * 100, 2) : 0.0,
            ];
        }

        return [
            'scope' => $this->resolveScopeLabel($actor, $scopedDoctorId),
            'total_pets' => $totalPets,
            'items' => $items,
        ];
    }

    private function resolveScopedDoctorId(User $actor, ?int $requestedDoctorId): ?int
    {
        if ($actor->isDoctor()) {
            return (int) $actor->id;
        }

        return $requestedDoctorId !== null ? $requestedDoctorId : null;
    }

    private function resolveScopeLabel(User $actor, ?int $scopedDoctorId): string
    {
        if ($actor->isDoctor()) {
            return 'doctor';
        }

        return $scopedDoctorId !== null ? 'doctor_filtered' : 'clinic';
    }

    private function applyDateEquals(Builder $query, string $column, string $date): Builder
    {
        if (DB::getDriverName() === 'sqlite') {
            return $query->whereDate($column, $date);
        }

        return $query->where($column, $date);
    }

    private function applyDateRange(Builder $query, string $column, ?string $from, ?string $to): Builder
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        if ($from !== null) {
            $isSqlite
                ? $query->whereDate($column, '>=', $from)
                : $query->where($column, '>=', $from);
        }

        if ($to !== null) {
            $isSqlite
                ? $query->whereDate($column, '<=', $to)
                : $query->where($column, '<=', $to);
        }

        return $query;
    }
}
