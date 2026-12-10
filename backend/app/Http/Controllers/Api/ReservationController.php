<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reservation\CheckAvailabilityRequest;
use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Requests\Reservation\UpdateReservationRequest;
use App\Http\Requests\Reservation\UpdateReservationStatusRequest;
use App\Http\Resources\ReservationResource;
use App\Http\Resources\RoomResource;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReservationController extends Controller
{
    private const RELATIONS = [
        'room',
        'booking.pet',
        'booking.owner',
        'booking.doctor',
        'booking.service',
    ];

    public function __construct(
        private readonly ReservationService $reservationService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $user = $request->user();
        $query = Reservation::query()->with(self::RELATIONS);

        if ($user->isDoctor()) {
            $query->whereHas('booking', fn ($b) => $b->where('doctor_id', $user->id));
        }

        if ($request->filled('room_id') && is_numeric($request->query('room_id'))) {
            $query->where('room_id', $request->integer('room_id'));
        }

        if ($request->filled('booking_id') && is_numeric($request->query('booking_id'))) {
            $query->where('booking_id', $request->integer('booking_id'));
        }

        if (is_string($request->query('status')) && $request->query('status') !== '') {
            $query->where('status', $request->query('status'));
        }

        $hasChronologicalFilter = false;

        if (is_string($request->query('date')) && trim($request->query('date')) !== '') {
            $date = $this->parseDateParam($request->query('date'));
            if ($date === null) {
                throw ValidationException::withMessages([
                    'date' => ['Format filter tanggal harus YYYY-MM-DD yang valid.'],
                ]);
            }

            $hasChronologicalFilter = true;
            $dayStart = $date->copy()->startOfDay()->format('Y-m-d H:i:s');
            $nextDayStart = $date->copy()->addDay()->startOfDay()->format('Y-m-d H:i:s');

            $query->where('start_at', '<', $nextDayStart)
                ->where('end_at', '>', $dayStart);
        }

        if (is_string($request->query('start_from')) && trim($request->query('start_from')) !== '') {
            $startFrom = $this->parseDateTimeParam($request->query('start_from'), false);
            if ($startFrom === null) {
                throw ValidationException::withMessages([
                    'start_from' => ['Format filter start_from tidak valid atau di luar rentang tahun 2000–2100.'],
                ]);
            }
            $hasChronologicalFilter = true;
            $query->where('start_at', '>=', $startFrom->format('Y-m-d H:i:s'));
        }

        if (is_string($request->query('end_to')) && trim($request->query('end_to')) !== '') {
            $endTo = $this->parseDateTimeParam($request->query('end_to'), true);
            if ($endTo === null) {
                throw ValidationException::withMessages([
                    'end_to' => ['Format filter end_to tidak valid atau di luar rentang tahun 2000–2100.'],
                ]);
            }
            $query->where('end_at', '<=', $endTo->format('Y-m-d H:i:s'));
        }

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('notes', 'like', "%{$escaped}%")
                    ->orWhereHas('room', fn ($r) => $r->where('name', 'like', "%{$escaped}%"))
                    ->orWhereHas('booking', function ($b) use ($escaped) {
                        $b->where('code', 'like', "%{$escaped}%")
                            ->orWhereHas('pet', fn ($p) => $p->where('name', 'like', "%{$escaped}%"));
                    });
            });
        }

        $hasChronologicalFilter ? $query->orderBy('start_at') : $query->latest('start_at');

        return ReservationResource::collection($query->paginate($perPage));
    }

    public function availability(CheckAvailabilityRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (! empty($validated['date']) && empty($validated['start_at']) && empty($validated['end_at'])) {
            $day = Carbon::createFromFormat('Y-m-d', $validated['date']);
            $dayStart = $day->copy()->startOfDay()->format('Y-m-d H:i:s');
            $nextDayStart = $day->copy()->addDay()->startOfDay()->format('Y-m-d H:i:s');

            $rooms = Room::query()
                ->where('is_active', true)
                ->when(! empty($validated['room_id']), fn ($q) => $q->where('id', (int) $validated['room_id']))
                ->with([
                    'reservations' => fn ($q) => $q
                        ->whereIn('status', ['reserved', 'in_use'])
                        ->where('start_at', '<', $nextDayStart)
                        ->where('end_at', '>', $dayStart)
                        ->with(['booking.pet', 'booking.owner', 'booking.doctor', 'booking.service'])
                        ->orderBy('start_at'),
                ])
                ->orderBy('name')
                ->get();

            $user = $request->user();
            $timeline = $rooms->map(fn (Room $room) => [
                'room' => new RoomResource($room),
                'slots' => $room->reservations->map(
                    fn (Reservation $slot) => $this->formatAvailabilitySlot($slot, $user, $request),
                )->values(),
            ])->values();

            return response()->json([
                'date' => $validated['date'],
                'data' => $timeline,
            ]);
        }

        $room = Room::findOrFail($validated['room_id']);
        $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
        $startAt = Carbon::parse($validated['start_at'])->timezone($appTimezone);
        $endAt = Carbon::parse($validated['end_at'])->timezone($appTimezone);
        $excludeId = isset($validated['exclude_id']) ? (int) $validated['exclude_id'] : null;

        if (! $room->is_active) {
            return response()->json([
                'available' => false,
                'reason' => 'Ruangan sedang tidak aktif.',
                'room' => new RoomResource($room),
                'conflicts' => [],
            ]);
        }

        $conflicts = $this->reservationService->findConflicts($room->id, $startAt, $endAt, $excludeId);
        $conflicts->load(['booking.pet', 'booking.doctor', 'booking.service']);
        $available = $conflicts->isEmpty();
        $user = $request->user();

        return response()->json([
            'available' => $available,
            'reason' => $available ? null : 'Ruangan sudah direservasi pada rentang waktu tersebut.',
            'room' => new RoomResource($room),
            'conflicts' => $conflicts->map(
                fn (Reservation $slot) => $this->formatAvailabilitySlot($slot, $user, $request),
            )->values(),
        ]);
    }

    public function store(StoreReservationRequest $request): JsonResponse
    {
        $reservation = $this->reservationService->create($request->validated(), $request->user());
        $reservation->load(self::RELATIONS);

        return response()->json([
            'message' => 'Reservasi ruangan berhasil ditambahkan.',
            'data' => new ReservationResource($reservation),
        ], 201);
    }

    public function show(Request $request, Reservation $reservation): JsonResponse
    {
        $reservation->load(self::RELATIONS);

        if (
            $request->user()->isDoctor()
            && ($reservation->booking === null || (int) $reservation->booking->doctor_id !== (int) $request->user()->id)
        ) {
            return response()->json([
                'message' => 'Dokter hanya dapat melihat detail reservasi ruangan untuk booking miliknya sendiri.',
            ], 403);
        }

        return response()->json([
            'data' => new ReservationResource($reservation),
        ]);
    }

    public function update(UpdateReservationRequest $request, Reservation $reservation): JsonResponse
    {
        $updated = $this->reservationService->update($reservation, $request->validated(), $request->user());
        $updated->load(self::RELATIONS);

        return response()->json([
            'message' => 'Reservasi ruangan berhasil diperbarui.',
            'data' => new ReservationResource($updated),
        ]);
    }

    public function updateStatus(UpdateReservationStatusRequest $request, Reservation $reservation): JsonResponse
    {
        $updated = $this->reservationService->transitionStatus(
            $reservation,
            $request->validated('status'),
            $request->user(),
        );
        $updated->load(self::RELATIONS);

        return response()->json([
            'message' => 'Status reservasi ruangan berhasil diperbarui.',
            'data' => new ReservationResource($updated),
        ]);
    }

    public function destroy(Reservation $reservation): JsonResponse
    {
        $deleted = DB::transaction(function () use ($reservation) {
            $locked = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, ['in_use', 'finished'], true)) {
                return false;
            }

            $locked->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'Reservasi yang sedang berlangsung atau sudah selesai tidak dapat dihapus.',
            ], 409);
        }

        return response()->json([
            'message' => 'Reservasi ruangan berhasil dihapus.',
        ]);
    }

    private function formatAvailabilitySlot(Reservation $slot, User $user, Request $request): array
    {
        if (
            $user->isDoctor()
            && ($slot->booking === null || (int) $slot->booking->doctor_id !== (int) $user->id)
        ) {
            return [
                'id' => $slot->id,
                'room_id' => $slot->room_id,
                'booking_id' => null,
                'start_at' => $slot->start_at?->toISOString(),
                'end_at' => $slot->end_at?->toISOString(),
                'status' => $slot->status,
                'notes' => null,
                'booking' => null,
                'is_own_booking' => false,
            ];
        }

        return (new ReservationResource($slot))->resolve($request);
    }

    private function parseDateParam(mixed $value): ?Carbon
    {
        if (! is_string($value) || ($trimmed = trim($value)) === '') {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);

            if ($parsed === false || $parsed->format('Y-m-d') !== $trimmed) {
                return null;
            }

            return ($parsed->year >= 2000 && $parsed->year <= 2100) ? $parsed : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function parseDateTimeParam(mixed $value, bool $endOfDayIfDateOnly): ?Carbon
    {
        if (! is_string($value) || ($trimmed = trim($value)) === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ]\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?(?:Z|[+-]\d{2}:?\d{2})?)?$/', $trimmed, $m) !== 1) {
            return null;
        }

        if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        try {
            $appTimezone = (string) config('app.timezone', 'Asia/Jakarta');
            $parsed = Carbon::parse($trimmed, $appTimezone)->timezone($appTimezone);

            if ($parsed->year < 2000 || $parsed->year > 2100) {
                return null;
            }

            if ($endOfDayIfDateOnly && strlen($trimmed) === 10) {
                return $parsed->endOfDay();
            }

            return $parsed;
        } catch (Throwable) {
            return null;
        }
    }
}
