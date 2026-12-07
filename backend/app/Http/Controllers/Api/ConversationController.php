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
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConversationController extends Controller
{
    private const SUMMARY_RELATIONS = ['owner', 'doctor', 'latestMessage.sender'];

    public function __construct(
        private readonly ChatService $chatService,
    ) {
    }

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
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('doctor', fn ($d) => $d->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('messages', fn ($m) => $m->where('body', 'like', "%{$search}%"));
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
            'data'    => new ConversationResource($conversation),
        ], 201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->chatService->assertCanAccess($request->user(), $conversation);

        $conversation->load([
            'owner',
            'doctor',
            'latestMessage.sender',
            'messages' => fn ($q) => $q->with('sender')->orderBy('id'),
        ])->loadCount('unreadMessages');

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
            'data'    => new MessageResource($message),
        ], 201);
    }

    public function markAsRead(Request $request, Conversation $conversation): JsonResponse
    {
        $markedCount = $this->chatService->markAsRead($conversation, $request->user());
        $conversation->refresh()->load(self::SUMMARY_RELATIONS)->loadCount('unreadMessages');

        return response()->json([
            'message'      => 'Pesan berhasil ditandai sudah dibaca.',
            'marked_count' => $markedCount,
            'data'         => new ConversationResource($conversation),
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
            'data'    => new ConversationResource($updated),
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
            'data'    => new ConversationResource($updated),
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
