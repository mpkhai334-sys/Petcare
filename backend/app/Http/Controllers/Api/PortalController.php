<?php

namespace App\Http\Controllers\Api;

use App\Events\ConversationUpdated;
use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Chat\StoreMessageRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MedicalRecordResource;
use App\Http\Resources\MessageResource;
use App\Http\Resources\OwnerResource;
use App\Http\Resources\PetResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\UserResource;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\MedicalRecord;
use App\Models\Message;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PortalController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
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
        $owner->loadCount(['pets', 'bookings', 'conversations']);

        return response()->json([
            'data' => new OwnerResource($owner),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $owner, $validated): void {
            $owner->update([
                'name' => trim($validated['name']),
                'phone' => trim($validated['phone']),
                'address' => isset($validated['address']) && trim((string) $validated['address']) !== ''
                    ? trim((string) $validated['address'])
                    : null,
            ]);

            $request->user()->update(['name' => trim($validated['name'])]);
        });

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => new OwnerResource($owner->fresh()),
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
            ->get();

        return UserResource::collection($doctors);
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

    public function storePet(Request $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'species' => ['required', Rule::in(['dog', 'cat', 'other'])],
            'breed' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'weight' => ['nullable', 'numeric', 'min:0.01', 'max:9999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $pet = $owner->pets()->create($validated)->refresh();

        return response()->json([
            'message' => 'Hewan peliharaan berhasil ditambahkan.',
            'data' => new PetResource($pet),
        ], 201);
    }

    public function updatePet(Request $request, Pet $pet): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        if ((int) $pet->owner_id !== (int) $owner->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data hewan ini.'], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'species' => ['sometimes', 'required', Rule::in(['dog', 'cat', 'other'])],
            'breed' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gender' => ['sometimes', 'required', Rule::in(['male', 'female'])],
            'birth_date' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'weight' => ['sometimes', 'nullable', 'numeric', 'min:0.01', 'max:9999.99'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        $pet->update($validated);

        return response()->json([
            'message' => 'Data hewan berhasil diperbarui.',
            'data' => new PetResource($pet->fresh()),
        ]);
    }

    public function destroyPet(Request $request, Pet $pet): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        if ((int) $pet->owner_id !== (int) $owner->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data hewan ini.'], 403);
        }

        $deleted = DB::transaction(function () use ($pet): bool {
            $lockedPet = Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail();

            if ($lockedPet->bookings()->exists() || $lockedPet->medicalRecords()->exists()) {
                return false;
            }

            $lockedPet->delete();

            return true;
        });

        if (! $deleted) {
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

    public function storeBooking(StoreBookingRequest $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $validated = $request->validated();

        $pet = Pet::findOrFail($validated['pet_id']);
        if ((int) $pet->owner_id !== (int) $owner->id) {
            return response()->json([
                'message' => 'Anda hanya dapat membuat janji temu untuk hewan peliharaan milik Anda sendiri.',
            ], 403);
        }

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

    public function storeConversation(Request $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'initial_message' => ['required', 'string', 'max:5000'],
        ]);

        $initialBody = trim($validated['initial_message']);

        $result = DB::transaction(function () use ($owner, $validated, $initialBody): array {
            $now = now();
            $conversation = Conversation::create([
                'owner_id' => $owner->id,
                'doctor_id' => null,
                'subject' => isset($validated['subject']) && trim((string) $validated['subject']) !== ''
                    ? trim((string) $validated['subject'])
                    : null,
                'status' => 'open',
                'last_message_at' => $now,
            ]);

            $message = $conversation->messages()->create([
                'sender_type' => 'owner',
                'sender_id' => null,
                'body' => $initialBody,
                'attachment_path' => null,
                'read_at' => null,
            ]);

            return ['conversation' => $conversation->refresh(), 'message' => $message];
        });

        ConversationUpdated::dispatch($result['conversation'], 'created');
        $result['message']->load(['sender', 'conversation']);
        MessageSent::dispatch($result['message']);

        $result['conversation']->load(['owner', 'doctor', 'latestMessage.sender']);

        return response()->json([
            'message' => 'Percakapan konsultasi berhasil dimulai.',
            'data' => new ConversationResource($result['conversation']),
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
        if ((int) $conversation->owner_id !== (int) $owner->id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke percakapan ini.'], 403);
        }

        $body = trim((string) ($request->validated('body') ?? ''));
        $attachment = $request->file('attachment');

        if ($body === '' && $attachment === null) {
            throw ValidationException::withMessages([
                'body' => ['Pesan atau lampiran wajib diisi.'],
            ]);
        }

        $storedPath = null;

        try {
            $message = DB::transaction(function () use ($conversation, $body, $attachment, &$storedPath): Message {
                $locked = Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();

                if ($locked->status === 'closed') {
                    throw ValidationException::withMessages([
                        'conversation' => ['Percakapan sudah ditutup oleh klinik. Silakan buat percakapan baru jika perlu bantuan lagi.'],
                    ]);
                }

                if ($attachment !== null) {
                    $storedPath = Storage::disk('local')->putFile('chat-attachments/'.$locked->id, $attachment);
                }

                $createdMessage = $locked->messages()->create([
                    'sender_type' => 'owner',
                    'sender_id' => null,
                    'body' => $body,
                    'attachment_path' => is_string($storedPath) && $storedPath !== '' ? $storedPath : null,
                    'read_at' => null,
                ]);

                $locked->update([
                    'last_message_at' => $createdMessage->created_at ?? now(),
                ]);

                return $createdMessage;
            });
        } catch (Throwable $exception) {
            if (is_string($storedPath) && $storedPath !== '') {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        $message->load(['sender', 'conversation']);
        MessageSent::dispatch($message);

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
        ]);
    }
}
