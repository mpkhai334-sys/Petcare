<?php

use App\Models\Conversation;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversations.{conversationId}', function (User $user, int|string $conversationId): bool {
    $conversation = Conversation::find((int) $conversationId);

    return $conversation !== null && ChatService::canAccessConversation($user, $conversation);
});

Broadcast::channel('clinic.conversations', function (User $user): bool {
    return (bool) $user->is_active && $user->role === 'admin';
});

Broadcast::channel('clinic.conversations.unassigned', function (User $user): bool {
    return (bool) $user->is_active && in_array($user->role, ['admin', 'doctor'], true);
});

Broadcast::channel('doctors.{doctorId}.conversations', function (User $user, int|string $doctorId): bool {
    return (bool) $user->is_active && $user->role === 'doctor' && (int) $user->id === (int) $doctorId;
});

Broadcast::channel('owners.{ownerId}.conversations', function (User $user, int|string $ownerId): bool {
    $profileId = $user->ownerProfile?->id;

    return (bool) $user->is_active && $user->role === 'owner' && $profileId !== null && (int) $profileId === (int) $ownerId;
});
