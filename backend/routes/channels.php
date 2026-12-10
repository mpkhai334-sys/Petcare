<?php

use App\Models\Conversation;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversations.{conversationId}', function (User $user, int|string $conversationId): bool {
    if (preg_match('/^[1-9]\d*$/', (string) $conversationId) !== 1) {
        return false;
    }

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
    if (preg_match('/^[1-9]\d*$/', (string) $doctorId) !== 1) {
        return false;
    }

    return (bool) $user->is_active && $user->role === 'doctor' && (int) $user->id === (int) $doctorId;
});

Broadcast::channel('owners.{ownerId}.conversations', function (User $user, int|string $ownerId): bool {
    if (! $user->is_active || $user->role !== 'customer') {
        return false;
    }

    if (preg_match('/^[1-9]\d*$/', (string) $ownerId) !== 1) {
        return false;
    }

    $profileId = $user->ownerProfile?->id;

    return $profileId !== null && (int) $profileId === (int) $ownerId;
});
