<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\StoreMessageRequest;
use App\Http\Requests\Portal\StorePortalBookingRequest;
use App\Http\Requests\Portal\StorePortalConversationRequest;
use App\Http\Requests\Portal\StorePortalPetRequest;
use App\Http\Requests\Portal\UpdatePortalPetRequest;
use App\Http\Requests\Portal\UpdatePortalProfileRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MedicalRecordResource;
use App\Http\Resources\MessageResource;
use App\Http\Resources\OwnerResource;
use App\Http\Resources\PetResource;
use App\Http\Resources\PublicStaffResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\VaccinationRecordResource;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\MedicalRecord;
use App\Models\Message;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Services\BookingService;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly ChatService $chatService,
    ) {}

    private function resolveOwner(Request $request): Owner
    {
        $owner = $request->user()->ownerProfile;
        abort_if($owner === null, 404, 'Profil pemilik hewan tidak ditemukan.');

        return $owner;
    }

    public function profile(Request $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $owner->loadCount(['pets']);

        return response()->json([
            'data' => new OwnerResource($owner),
        ]);
    }

    public function updateProfile(UpdatePortalProfileRequest $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $validated = $request->validated();

        $updatedOwner = DB::transaction(function () use ($request, $owner, $validated): Owner {
            $lockedOwner = Owner::whereKey($owner->id)->lockForUpdate()->firstOrFail();
            $lockedUser = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();

            $ownerPayload = [
                'name' => trim($validated['name']),
                'phone' => trim($validated['phone']),
            ];
            if (array_key_exists('address', $validated)) {
                $ownerPayload['address'] = is_string($validated['address']) && trim($validated['address']) !== ''
                    ? trim($validated['address'])
                    : null;
            }

            $lockedOwner->update($ownerPayload);
            $lockedUser->update(['name' => trim($validated['name'])]);

            return $lockedOwner->fresh();
        }, 3);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => new OwnerResource($updatedOwner),
        ]);
    }

    public function catalogServices(): AnonymousResourceCollection
    {
        $services = Service::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return ServiceResource::collection($services);
    }

    public function catalogDoctors(): AnonymousResourceCollection
    {
        $doctors = User::query()
            ->where('role', 'doctor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'specialization', 'avatar']);

        return PublicStaffResource::collection($doctors);
    }

    public function pets(Request $request): AnonymousResourceCollection
    {
        $owner = $this->resolveOwner($request);
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $pets = $owner->pets()
            ->latest('id')
            ->paginate($perPage);

        return PetResource::collection($pets);
    }

    public function storePet(StorePortalPetRequest $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $validated = $request->validated();

        $pet = $owner->pets()->create($validated)->refresh();

        return response()->json([
            'message' => 'Hewan peliharaan berhasil ditambahkan.',
            'data' => new PetResource($pet),
        ], 201);
    }

    public function updatePet(UpdatePortalPetRequest $request, Pet $pet): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $validated = $request->validated();

        $updatedPet = DB::transaction(function () use ($pet, $owner, $validated): ?Pet {
            $lockedPet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedPet->owner_id !== (int) $owner->id) {
                return null;
            }

            $lockedPet->update($validated);

            return $lockedPet->fresh();
        }, 3);

        if ($updatedPet === null) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data hewan ini.'], 403);
        }

        return response()->json([
            'message' => 'Data hewan berhasil diperbarui.',
            'data' => new PetResource($updatedPet),
        ]);
    }

    public function destroyPet(Request $request, Pet $pet): JsonResponse
    {
        $owner = $this->resolveOwner($request);

        $outcome = DB::transaction(function () use ($pet, $owner): string {
            $lockedPet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedPet->owner_id !== (int) $owner->id) {
                return 'forbidden';
            }

            if (
                $lockedPet->bookings()->exists()
                || $lockedPet->medicalRecords()->exists()
                || $lockedPet->vaccinationRecords()->exists()
            ) {
                return 'conflict';
            }

            $lockedPet->delete();

            return 'deleted';
        }, 3);

        if ($outcome === 'forbidden') {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data hewan ini.'], 403);
        }

        if ($outcome === 'conflict') {
            return response()->json([
                'message' => 'Hewan tidak dapat dihapus karena sudah memiliki riwayat booking atau rekam medis.',
            ], 409);
        }

        return response()->json([
            'message' => 'Data hewan berhasil dihapus.',
        ]);
    }

    public function bookings(Request $request): AnonymousResourceCollection
    {
        $owner = $this->resolveOwner($request);
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = Booking::query()
            ->where('owner_id', $owner->id)
            ->with(['pet', 'service', 'doctor', 'medicalRecord']);

        if (is_string($request->query('status')) && $request->query('status') !== '') {
            $query->where('status', $request->query('status'));
        }

        $bookings = $query
            ->orderByDesc('booking_date')
            ->orderBy('start_time')
            ->paginate($perPage);

        return BookingResource::collection($bookings);
    }

    public function storeBooking(StorePortalBookingRequest $request): JsonResponse
    {
        $this->resolveOwner($request);
        $validated = $request->validated();

        $booking = $this->bookingService->createBooking($validated, $request->user());
        $booking->load(['pet', 'service', 'doctor']);

        return response()->json([
            'message' => 'Janji temu berhasil dibuat.',
            'data' => new BookingResource($booking),
        ], 201);
    }

    public function cancelBooking(Request $request, Booking $booking): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        if ((int) $booking->owner_id !== (int) $owner->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk membatalkan janji temu ini.',
            ], 403);
        }

        $this->bookingService->updateStatus($booking, 'cancelled', $request->user());

        return response()->json([
            'message' => 'Janji temu berhasil dibatalkan.',
        ]);
    }

    public function medicalRecords(Request $request): AnonymousResourceCollection
    {
        $owner = $this->resolveOwner($request);
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = MedicalRecord::query()
            ->whereHas('pet', fn ($q) => $q->where('owner_id', $owner->id))
            ->with(['pet', 'doctor', 'booking.service']);

        if ($request->filled('pet_id') && is_numeric($request->query('pet_id'))) {
            $query->where('pet_id', $request->integer('pet_id'));
        }

        return MedicalRecordResource::collection($query->latest('id')->paginate($perPage));
    }

    public function showMedicalRecord(Request $request, MedicalRecord $medicalRecord): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $medicalRecord->load(['pet', 'doctor', 'booking.service']);

        if ((int) $medicalRecord->pet?->owner_id !== (int) $owner->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke rekam medis ini.'], 403);
        }

        return response()->json([
            'data' => new MedicalRecordResource($medicalRecord),
        ]);
    }

    public function downloadMedicalRecordAttachment(
        Request $request,
        MedicalRecord $medicalRecord,
        int $index,
    ): StreamedResponse|JsonResponse {
        $owner = $this->resolveOwner($request);
        $medicalRecord->loadMissing('pet');

        if ((int) $medicalRecord->pet?->owner_id !== (int) $owner->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke lampiran ini.'], 403);
        }

        $attachments = array_values(array_filter(
            $medicalRecord->attachments ?? [],
            fn ($item) => is_string($item) && trim($item) !== '',
        ));

        if (! isset($attachments[$index]) || ! Storage::disk('local')->exists($attachments[$index])) {
            return response()->json(['message' => 'Lampiran rekam medis tidak ditemukan.'], 404);
        }

        return Storage::disk('local')->response($attachments[$index], null, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function vaccinations(Request $request): AnonymousResourceCollection
    {
        $owner = $this->resolveOwner($request);
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = VaccinationRecord::query()
            ->whereHas('pet', fn ($q) => $q->where('owner_id', $owner->id))
            ->with(['pet', 'doctor', 'medicalRecord']);

        if ($request->filled('pet_id') && is_numeric($request->query('pet_id'))) {
            $query->where('pet_id', $request->integer('pet_id'));
        }

        if ($request->has('upcoming_only') && $request->boolean('upcoming_only')) {
            $query->whereNotNull('next_due_date')
                ->whereDate('next_due_date', '>=', today());
        }

        $records = $query
            ->orderByDesc('administered_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return VaccinationRecordResource::collection($records);
    }

    public function showVaccination(Request $request, VaccinationRecord $vaccinationRecord): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $vaccinationRecord->load(['pet', 'doctor', 'medicalRecord']);

        if ((int) $vaccinationRecord->pet?->owner_id !== (int) $owner->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke catatan vaksinasi ini.'], 403);
        }

        return response()->json([
            'data' => new VaccinationRecordResource($vaccinationRecord),
        ]);
    }

    public function conversations(Request $request): AnonymousResourceCollection
    {
        $owner = $this->resolveOwner($request);
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        $conversations = Conversation::query()
            ->where('owner_id', $owner->id)
            ->with(['owner', 'doctor', 'latestMessage.sender'])
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate($perPage);

        return ConversationResource::collection($conversations);
    }

    public function storeConversation(StorePortalConversationRequest $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $conversation = $this->chatService->createOwnerConversation($owner, $request->validated());
        $conversation->load(['owner', 'doctor', 'latestMessage.sender']);

        return response()->json([
            'message' => 'Percakapan konsultasi berhasil dimulai.',
            'data' => new ConversationResource($conversation),
        ], 201);
    }

    public function showConversation(Request $request, Conversation $conversation): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        if ((int) $conversation->owner_id !== (int) $owner->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke percakapan ini.'], 403);
        }

        $conversation->load(['owner', 'doctor', 'latestMessage.sender']);
        $recentMessages = $conversation->messages()
            ->with('sender')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        $conversation->setRelation('messages', $recentMessages);

        return response()->json([
            'data' => new ConversationResource($conversation),
        ]);
    }

    public function sendMessage(StoreMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $owner = $this->resolveOwner($request);

        $message = $this->chatService->sendOwnerMessage(
            $conversation,
            $owner,
            $request->validated(),
            $request->file('attachment'),
        );

        return response()->json([
            'message' => 'Pesan berhasil dikirim.',
            'data' => new MessageResource($message),
        ], 201);
    }

    public function downloadChatAttachment(
        Request $request,
        Conversation $conversation,
        Message $message,
    ): StreamedResponse|JsonResponse {
        $owner = $this->resolveOwner($request);
        if ((int) $conversation->owner_id !== (int) $owner->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke lampiran ini.'], 403);
        }

        if ((int) $message->conversation_id !== (int) $conversation->id) {
            return response()->json(['message' => 'Lampiran tidak ditemukan pada percakapan ini.'], 404);
        }

        $path = $message->attachment_path;
        if (! is_string($path) || trim($path) === '' || ! Storage::disk('local')->exists($path)) {
            return response()->json(['message' => 'File lampiran tidak ditemukan.'], 404);
        }

        return Storage::disk('local')->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }
}
