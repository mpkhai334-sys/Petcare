<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Booking\UpdateBookingStatusRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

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

        $query = Booking::with(['pet', 'owner', 'service', 'doctor', 'createdBy']);

        // Doctor only sees their own appointments
        if ($user->isDoctor()) {
            $query->where('doctor_id', $user->id);
        } elseif ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('booking_date', $request->date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', $search)
                  ->orWhereHas('pet', fn ($p) => $p->where('name', 'like', $search))
                  ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', $search));
            });
        }

        $perPage = (int) $request->input('per_page', 15);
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
        $booking = $this->bookingService->createBooking(
            $request->validated(),
            $request->user()->id
        );

        $booking->load(['pet', 'owner', 'service', 'doctor', 'createdBy']);

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(201);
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

        $booking->load(['pet', 'owner', 'service', 'doctor', 'createdBy']);

        return response()->json([
            'data' => new BookingResource($booking),
        ]);
    }

    /**
     * Update booking status through the state machine.
     */
    public function updateStatus(UpdateBookingStatusRequest $request, Booking $booking): JsonResponse
    {
        try {
            $updated = $this->bookingService->updateStatus(
                $booking,
                $request->status,
                $request->user(),
                $request->notes
            );
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 403);
        }

        $updated->load(['pet', 'owner', 'service', 'doctor', 'createdBy']);

        return response()->json([
            'message' => 'Status booking berhasil diperbarui.',
            'data'    => new BookingResource($updated),
        ]);
    }

    /**
     * Cancel an active booking.
     */
    public function destroy(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();

        if ($user->isDoctor() && (int) $booking->doctor_id !== (int) $user->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses untuk membatalkan booking ini.',
            ], 403);
        }

        if ($booking->status === 'cancelled') {
            return response()->json([
                'message' => 'Booking sudah dibatalkan sebelumnya.',
            ], 422);
        }

        if ($booking->status === 'done') {
            return response()->json([
                'message' => 'Booking yang sudah selesai tidak dapat dibatalkan.',
            ], 422);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Booking berhasil dibatalkan.',
        ]);
    }
}
