<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ScheduleConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\AvailableSlotsRequest;
use App\Http\Requests\Schedule\ReviewDoctorScheduleOverrideRequest;
use App\Http\Requests\Schedule\StoreDoctorScheduleOverrideRequest;
use App\Http\Requests\Schedule\StoreDoctorScheduleRequest;
use App\Http\Requests\Schedule\UpdateDoctorScheduleRequest;
use App\Http\Resources\DoctorScheduleOverrideResource;
use App\Http\Resources\DoctorScheduleResource;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\Service;
use App\Models\User;
use App\Services\DoctorScheduleService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DoctorScheduleController extends Controller
{
    public function __construct(
        private readonly DoctorScheduleService $scheduleService,
    ) {}

    public function index(Request $request, User $doctor): AnonymousResourceCollection
    {
        if ($request->user()?->isCustomer() && (! $doctor->isDoctor() || ! $doctor->is_active)) {
            abort(404, 'Data dokter tidak ditemukan.');
        }

        $schedules = $this->scheduleService->listWeeklySchedules($doctor);

        if ($request->user()?->isCustomer()) {
            $schedules = $schedules->filter(static fn (DoctorSchedule $s): bool => (bool) $s->is_active)->values();
        }

        return DoctorScheduleResource::collection($schedules);
    }

    public function store(StoreDoctorScheduleRequest $request, User $doctor): JsonResponse
    {
        $schedule = $this->scheduleService->createWeeklyShift($doctor, $request->validated());

        return response()->json([
            'message' => 'Shift jadwal praktik dokter berhasil ditambahkan.',
            'data' => new DoctorScheduleResource($schedule),
        ], 201);
    }

    public function update(UpdateDoctorScheduleRequest $request, DoctorSchedule $doctorSchedule): JsonResponse
    {
        try {
            $updated = $this->scheduleService->updateWeeklyShift($doctorSchedule, $request->validated());
        } catch (ScheduleConflictException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'conflicting_bookings_count' => $exception->conflictingBookingsCount,
            ], 409);
        }

        return response()->json([
            'message' => 'Shift jadwal praktik dokter berhasil diperbarui.',
            'data' => new DoctorScheduleResource($updated),
        ]);
    }

    public function destroy(DoctorSchedule $doctorSchedule): JsonResponse
    {
        try {
            $this->scheduleService->deleteWeeklyShift($doctorSchedule);
        } catch (ScheduleConflictException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'conflicting_bookings_count' => $exception->conflictingBookingsCount,
            ], 409);
        }

        return response()->json([
            'message' => 'Shift jadwal praktik dokter berhasil dihapus.',
        ]);
    }

    public function availableSlots(AvailableSlotsRequest $request, User $doctor): JsonResponse
    {
        $validated = $request->validated();
        $isCustomer = (bool) $request->user()?->isCustomer();

        if ($isCustomer && (! $doctor->isDoctor() || ! $doctor->is_active)) {
            abort(404, 'Data dokter tidak ditemukan.');
        }

        $service = isset($validated['service_id']) ? Service::find($validated['service_id']) : null;

        $slots = $this->scheduleService->getAvailableSlots(
            $doctor,
            $validated['date'],
            $service,
            $isCustomer,
        );

        return response()->json([
            'data' => $slots,
        ]);
    }

    public function listOverrides(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $user = $request->user();

        $query = DoctorScheduleOverride::query()
            ->with(['doctor', 'requester', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderBy('date')
            ->latest('id');

        if ($user->isDoctor()) {
            $query->where('doctor_id', $user->id);
        } elseif ($request->filled('doctor_id') && is_numeric($request->query('doctor_id'))) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        if (is_string($request->query('status')) && in_array($request->query('status'), DoctorScheduleOverride::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }

        if (is_string($request->query('date_from')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('date_from')) === 1) {
            $query->where('date', '>=', $request->query('date_from'));
        }

        return DoctorScheduleOverrideResource::collection($query->paginate($perPage));
    }

    public function storeOverride(StoreDoctorScheduleOverrideRequest $request): JsonResponse
    {
        try {
            $override = $this->scheduleService->createOverride($request->user(), $request->validated());
        } catch (AuthorizationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        } catch (ScheduleConflictException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'conflicting_bookings_count' => $exception->conflictingBookingsCount,
            ], 409);
        }

        $message = $override->status === 'approved'
            ? 'Jadwal khusus/libur dokter berhasil ditetapkan.'
            : 'Pengajuan izin perubahan jadwal berhasil dikirim ke admin untuk persetujuan.';

        return response()->json([
            'message' => $message,
            'data' => new DoctorScheduleOverrideResource($override),
        ], 201);
    }

    public function reviewOverride(
        ReviewDoctorScheduleOverrideRequest $request,
        DoctorScheduleOverride $doctorScheduleOverride,
    ): JsonResponse {
        $validated = $request->validated();

        try {
            $reviewed = $this->scheduleService->reviewOverride(
                $doctorScheduleOverride,
                $request->user(),
                $validated['status'],
                $validated['review_notes'] ?? null,
            );
        } catch (ScheduleConflictException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'conflicting_bookings_count' => $exception->conflictingBookingsCount,
            ], 409);
        }

        $message = $reviewed->status === 'approved'
            ? 'Pengajuan izin dokter berhasil disetujui.'
            : 'Pengajuan izin dokter telah ditolak.';

        return response()->json([
            'message' => $message,
            'data' => new DoctorScheduleOverrideResource($reviewed),
        ]);
    }

    public function destroyOverride(Request $request, DoctorScheduleOverride $doctorScheduleOverride): JsonResponse
    {
        try {
            $this->scheduleService->deleteOverride($doctorScheduleOverride, $request->user());
        } catch (AuthorizationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 403);
        } catch (ScheduleConflictException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'conflicting_bookings_count' => $exception->conflictingBookingsCount,
            ], 409);
        }

        return response()->json([
            'message' => 'Data izin/perubahan jadwal berhasil dihapus.',
        ]);
    }
}
