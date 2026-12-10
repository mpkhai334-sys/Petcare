<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Booking\UpdateBookingStatusRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingController extends Controller
{
    public function __construct(
        protected BookingService $bookingService
    ) {}

    /**
     * Display a listing of bookings with filtering and RBAC scoping.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $query = Booking::with(['pet', 'owner', 'service', 'doctor', 'createdBy', 'medicalRecord']);

        // Doctor only sees their own appointments
        if ($user->isDoctor()) {
            $query->where('doctor_id', $user->id);
        } elseif ($request->filled('doctor_id') && is_numeric($request->query('doctor_id'))) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        if (is_string($request->query('date')) && ($dateStr = trim($request->query('date'))) !== '') {
            $parsedDate = null;
            try {
                $candidate = Carbon::createFromFormat('Y-m-d', $dateStr);
                if ($candidate !== false && $candidate->format('Y-m-d') === $dateStr) {
                    $parsedDate = $candidate->format('Y-m-d');
                }
            } catch (Throwable) {
                $parsedDate = null;
            }

            if ($parsedDate === null) {
                throw ValidationException::withMessages([
                    'date' => ['Format filter tanggal harus YYYY-MM-DD.'],
                ]);
            }

            if (DB::getDriverName() === 'sqlite') {
                $query->whereDate('booking_date', $parsedDate);
            } else {
                $query->where('booking_date', $parsedDate);
            }
        }

        if (is_string($request->query('status')) && $request->query('status') !== '') {
            $query->where('status', $request->query('status'));
        }

        if (is_string($request->query('search')) && ($searchTerm = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $searchTerm);
            $search = '%'.$escaped.'%';
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', $search)
                    ->orWhereHas('pet', fn ($p) => $p->where('name', 'like', $search))
                    ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', $search));
            });
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $bookings = $query->orderBy('booking_date', 'desc')
            ->orderBy('start_time', 'asc')
            ->paginate($perPage);

        return BookingResource::collection($bookings);
    }

    /**
     * Store a newly created booking in storage.
     */
    public function store(StoreBookingRequest $request): JsonResponse
    {
        try {
            $booking = $this->bookingService->createBooking(
                $request->validated(),
                $request->user()
            );
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }

        $booking->load(['pet', 'owner', 'service', 'doctor', 'createdBy']);

        return response()->json([
            'message' => 'Booking berhasil dibuat.',
            'data' => new BookingResource($booking),
        ], 201);
    }

    /**
     * Display the specified booking.
     */
    public function show(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();

        if ($user->isDoctor() && (int) $booking->doctor_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses untuk melihat data booking ini.',
            ], 403);
        }

        $booking->load(['pet', 'owner', 'service', 'doctor', 'createdBy', 'reservation.room', 'medicalRecord']);

        return response()->json([
            'data' => new BookingResource($booking),
        ]);
    }

    /**
     * Update booking status through the state machine.
     */
    public function updateStatus(UpdateBookingStatusRequest $request, Booking $booking): JsonResponse
    {
        $validated = $request->validated();

        try {
            $updated = $this->bookingService->updateStatus(
                $booking,
                $validated['status'],
                $request->user(),
                $validated['notes'] ?? null
            );
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }

        $updated->load(['pet', 'owner', 'service', 'doctor', 'createdBy']);

        return response()->json([
            'message' => 'Status booking berhasil diperbarui.',
            'data' => new BookingResource($updated),
        ]);
    }

    /**
     * Cancel an active booking.
     */
    public function destroy(Request $request, Booking $booking): JsonResponse
    {
        try {
            $this->bookingService->updateStatus(
                $booking,
                'cancelled',
                $request->user()
            );
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'message' => 'Booking berhasil dibatalkan.',
        ]);
    }
}
