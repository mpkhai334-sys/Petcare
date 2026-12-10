<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\AssignConversationDoctorRequest;
use App\Http\Requests\Chat\StoreConversationRequest;
use App\Http\Requests\Chat\StoreMessageRequest;
use App\Http\Requests\Chat\UpdateConversationStatusRequest;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConversationController extends Controller
{
    private const SUMMARY_RELATIONS = ['owner', 'doctor', 'latestMessage.sender'];

    public function __construct(
        private readonly ChatService $chatService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $query = Conversation::query()
            ->with(self::SUMMARY_RELATIONS)
            ->withCount('unreadMessages');

        if ($user->role === 'doctor') {
            $query->where(function ($q) use ($user) {
                $q->where('doctor_id', $user->id)->orWhereNull('doctor_id');
            });
        }

        if (is_string($request->query('status')) && in_array($request->query('status'), ['open', 'closed'], true)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('owner_id') && is_numeric($request->query('owner_id'))) {
            $query->where('owner_id', $request->integer('owner_id'));
        }

        $doctorFilter = $request->query('doctor_id');
        if ($doctorFilter === 'unassigned') {
            $query->whereNull('doctor_id');
        } elseif ($doctorFilter === 'mine') {
            $query->where('doctor_id', $user->id);
        } elseif ($user->role === 'admin' && $request->filled('doctor_id') && is_numeric($doctorFilter)) {
            $query->where('doctor_id', (int) $doctorFilter);
        }

        if ($request->has('unread_only') && $request->query('unread_only') !== '' && $request->boolean('unread_only')) {
            $query->whereHas('unreadMessages');
        }

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('subject', 'like', "%{$escaped}%")
                    ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', "%{$escaped}%")->orWhere('phone', 'like', "%{$escaped}%"))
                    ->orWhereHas('doctor', fn ($d) => $d->where('name', 'like', "%{$escaped}%"))
                    ->orWhereHas('messages', fn ($m) => $m->where('body', 'like', "%{$escaped}%"));
            });
        }

        $conversations = $query
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate($perPage);

        return ConversationResource::collection($conversations);
    }

    public function store(StoreConversationRequest $request): JsonResponse
    {
        $conversation = $this->chatService->createConversation(
            $request->validated(),
            $request->user(),
        );
        $conversation->load(self::SUMMARY_RELATIONS)->loadCount('unreadMessages');

        return response()->json([
            'message' => 'Percakapan berhasil dibuat.',
            'data' => new ConversationResource($conversation),
        ], 201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->chatService->assertCanAccess($request->user(), $conversation);

        $conversation->load([
            'owner',
            'doctor',
            'latestMessage.sender',
        ])->loadCount('unreadMessages');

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

    public function messages(Request $request, Conversation $conversation): AnonymousResourceCollection
    {
        $this->chatService->assertCanAccess($request->user(), $conversation);

        $perPage = min(max((int) $request->integer('per_page', 30), 1), 100);
        $direction = $request->query('order') === 'desc' ? 'desc' : 'asc';

        $messages = $conversation->messages()
            ->with('sender')
            ->orderBy('id', $direction)
            ->paginate($perPage);

        return MessageResource::collection($messages);
    }

    public function downloadAttachment(Request $request, Conversation $conversation, Message $message): StreamedResponse|JsonResponse
    {
        $this->chatService->assertCanAccess($request->user(), $conversation);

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

    public function sendMessage(StoreMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $message = $this->chatService->sendMessage(
            $conversation,
            $request->validated(),
            $request->user(),
            $request->file('attachment'),
        );

        return response()->json([
            'message' => 'Pesan berhasil dikirim.',
            'data' => new MessageResource($message),
        ], 201);
    }

    public function markAsRead(Request $request, Conversation $conversation): JsonResponse
    {
        $markedCount = $this->chatService->markAsRead($conversation, $request->user());
        $conversation->refresh()->load(self::SUMMARY_RELATIONS)->loadCount('unreadMessages');

        return response()->json([
            'message' => 'Pesan berhasil ditandai sudah dibaca.',
            'marked_count' => $markedCount,
            'data' => new ConversationResource($conversation),
        ]);
    }

    public function updateStatus(UpdateConversationStatusRequest $request, Conversation $conversation): JsonResponse
    {
        $updated = $this->chatService->updateStatus(
            $conversation,
            $request->validated('status'),
            $request->user(),
        );
        $updated->load(self::SUMMARY_RELATIONS)->loadCount('unreadMessages');

        return response()->json([
            'message' => 'Status percakapan berhasil diperbarui.',
            'data' => new ConversationResource($updated),
        ]);
    }

    public function assignDoctor(AssignConversationDoctorRequest $request, Conversation $conversation): JsonResponse
    {
        $doctorId = $request->validated('doctor_id');

        $updated = $this->chatService->assignDoctor(
            $conversation,
            $doctorId !== null ? (int) $doctorId : null,
            $request->user(),
        );
        $updated->load(self::SUMMARY_RELATIONS)->loadCount('unreadMessages');

        return response()->json([
            'message' => 'Dokter penanggung jawab percakapan berhasil diperbarui.',
            'data' => new ConversationResource($updated),
        ]);
    }

    public function destroy(Request $request, Conversation $conversation): JsonResponse
    {
        $this->chatService->deleteConversation($conversation, $request->user());

        return response()->json([
            'message' => 'Percakapan berhasil dihapus.',
        ]);
    }
}
