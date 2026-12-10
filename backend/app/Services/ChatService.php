<?php

namespace App\Services;

use App\Events\ConversationUpdated;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Owner;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ChatService
{
    public static function canAccessConversation(User $user, Conversation $conversation): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'doctor') {
            return $conversation->doctor_id === null
                || (int) $conversation->doctor_id === (int) $user->id;
        }

        if ($user->role === 'owner') {
            $ownerId = $user->ownerProfile?->id;

            return $ownerId !== null && (int) $conversation->owner_id === (int) $ownerId;
        }

        return false;
    }

    public function assertCanAccess(User $user, Conversation $conversation): void
    {
        if (! self::canAccessConversation($user, $conversation)) {
            throw new AuthorizationException('Anda tidak memiliki akses ke percakapan ini.');
        }
    }

    public function createConversation(array $data, User $actor): Conversation
    {
        if ($actor->role === 'doctor') {
            if (
                array_key_exists('doctor_id', $data)
                && $data['doctor_id'] !== null
                && (int) $data['doctor_id'] !== (int) $actor->id
            ) {
                throw new AuthorizationException('Dokter tidak dapat membuat percakapan atas nama dokter lain.');
            }

            $doctorId = array_key_exists('doctor_id', $data)
                ? ($data['doctor_id'] !== null ? (int) $data['doctor_id'] : null)
                : (int) $actor->id;
        } else {
            $doctorId = isset($data['doctor_id']) ? (int) $data['doctor_id'] : null;
        }

        if ($doctorId !== null) {
            $this->assertActiveDoctor($doctorId);
        }

        $initialBody = isset($data['initial_message']) ? trim((string) $data['initial_message']) : '';

        /** @var array{conversation: Conversation, message: ?Message} $result */
        $result = DB::transaction(function () use ($data, $actor, $doctorId, $initialBody): array {
            $now = now();

            $conversation = Conversation::create([
                'owner_id' => (int) $data['owner_id'],
                'doctor_id' => $doctorId,
                'subject' => isset($data['subject']) && trim((string) $data['subject']) !== ''
                    ? trim((string) $data['subject'])
                    : null,
                'status' => 'open',
                'last_message_at' => $initialBody !== '' ? $now : null,
            ]);

            $initialMessage = null;

            if ($initialBody !== '') {
                $initialMessage = $conversation->messages()->create([
                    'sender_type' => 'staff',
                    'sender_id' => $actor->id,
                    'body' => $initialBody,
                    'attachment_path' => null,
                    'read_at' => $now,
                ]);
            }

            return [
                'conversation' => $conversation->refresh(),
                'message' => $initialMessage,
            ];
        });

        ConversationUpdated::dispatch($result['conversation'], 'created');

        if ($result['message'] !== null) {
            $result['message']->load(['sender', 'conversation']);
            MessageSent::dispatch($result['message']);
        }

        return $result['conversation'];
    }

    public function createOwnerConversation(Owner $owner, array $data): Conversation
    {
        $initialBody = trim((string) ($data['initial_message'] ?? ''));

        /** @var array{conversation: Conversation, message: Message} $result */
        $result = DB::transaction(function () use ($owner, $data, $initialBody): array {
            $now = now();

            $conversation = Conversation::create([
                'owner_id' => $owner->id,
                'doctor_id' => null,
                'subject' => isset($data['subject']) && trim((string) $data['subject']) !== ''
                    ? trim((string) $data['subject'])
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

            return [
                'conversation' => $conversation->refresh(),
                'message' => $message,
            ];
        });

        ConversationUpdated::dispatch($result['conversation'], 'created');
        $result['message']->load(['sender', 'conversation']);
        MessageSent::dispatch($result['message']);

        return $result['conversation'];
    }

    public function sendOwnerMessage(
        Conversation $conversation,
        array $data,
        ?UploadedFile $attachment = null,
    ): Message {
        $body = trim((string) ($data['body'] ?? ''));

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

        return $message;
    }

    public function sendMessage(
        Conversation $conversation,
        array $data,
        User $actor,
        ?UploadedFile $attachment = null,
    ): Message {
        $this->assertCanAccess($actor, $conversation);

        $body = trim((string) ($data['body'] ?? ''));

        if ($body === '' && $attachment === null) {
            throw ValidationException::withMessages([
                'body' => ['Pesan atau lampiran wajib diisi.'],
            ]);
        }

        $storedPath = null;

        try {
            $message = DB::transaction(function () use (
                $conversation,
                $actor,
                $body,
                $attachment,
                &$storedPath,
            ): Message {
                $locked = Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();

                $this->assertCanAccess($actor, $locked);

                if ($locked->status === 'closed') {
                    throw ValidationException::withMessages([
                        'conversation' => ['Percakapan sudah ditutup dan tidak dapat menerima pesan baru.'],
                    ]);
                }

                if ($attachment !== null) {
                    $storedPath = Storage::disk('local')->putFile('chat-attachments/'.$locked->id, $attachment);
                }

                $createdMessage = $locked->messages()->create([
                    'sender_type' => 'staff',
                    'sender_id' => $actor->id,
                    'body' => $body,
                    'attachment_path' => is_string($storedPath) && $storedPath !== '' ? $storedPath : null,
                    'read_at' => now(),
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

        return $message;
    }

    public function markAsRead(Conversation $conversation, User $actor): int
    {
        $this->assertCanAccess($actor, $conversation);

        $updatedCount = $conversation->messages()
            ->where('sender_type', 'owner')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($updatedCount > 0) {
            ConversationUpdated::dispatch($conversation->fresh(), 'messages_read');
        }

        return $updatedCount;
    }

    public function updateStatus(Conversation $conversation, string $status, User $actor): Conversation
    {
        $updated = DB::transaction(function () use ($conversation, $status, $actor): array {
            $locked = Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            $this->assertCanAccess($actor, $locked);

            if ($actor->role === 'doctor' && $locked->doctor_id === null) {
                throw new AuthorizationException('Hanya admin yang dapat mengubah status percakapan yang belum ditugaskan.');
            }

            $changed = $locked->status !== $status;
            if ($changed) {
                $locked->update(['status' => $status]);
            }

            return ['conversation' => $locked->fresh(), 'changed' => $changed];
        });

        if ($updated['changed']) {
            ConversationUpdated::dispatch($updated['conversation'], 'status_changed');
        }

        return $updated['conversation'];
    }

    public function assignDoctor(Conversation $conversation, ?int $doctorId, User $actor): Conversation
    {
        if ($actor->role !== 'admin') {
            throw new AuthorizationException('Hanya admin yang dapat menetapkan atau memindahkan dokter pada percakapan.');
        }

        if ($doctorId !== null) {
            $this->assertActiveDoctor($doctorId);
        }

        $result = DB::transaction(function () use ($conversation, $doctorId): array {
            $locked = Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            $previousDoctorId = $locked->doctor_id !== null ? (int) $locked->doctor_id : null;

            if ($previousDoctorId === $doctorId) {
                return ['conversation' => $locked, 'previousDoctorId' => $previousDoctorId, 'changed' => false];
            }

            $locked->update(['doctor_id' => $doctorId]);

            return ['conversation' => $locked->fresh(), 'previousDoctorId' => $previousDoctorId, 'changed' => true];
        });

        if ($result['changed']) {
            ConversationUpdated::dispatch($result['conversation'], 'doctor_assigned', $result['previousDoctorId']);
        }

        return $result['conversation'];
    }

    public function deleteConversation(Conversation $conversation, User $actor): void
    {
        if ($actor->role !== 'admin') {
            throw new AuthorizationException('Hanya admin yang dapat menghapus percakapan.');
        }

        $snapshot = DB::transaction(function () use ($conversation): Conversation {
            $locked = Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();

            $attachmentPaths = $locked->messages()
                ->whereNotNull('attachment_path')
                ->pluck('attachment_path')
                ->filter(fn ($path) => is_string($path) && $path !== '' && ! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://'))
                ->values()
                ->all();

            $copy = $locked->replicate();
            $copy->id = $locked->id;
            $copy->updated_at = $locked->updated_at;

            $locked->delete();

            if (! empty($attachmentPaths)) {
                DB::afterCommit(static function () use ($attachmentPaths): void {
                    Storage::disk('local')->delete($attachmentPaths);
                });
            }

            return $copy;
        });

        ConversationUpdated::dispatch($snapshot, 'deleted');
    }

    private function assertActiveDoctor(int $doctorId): void
    {
        $doctor = User::find($doctorId);

        if ($doctor === null || $doctor->role !== 'doctor' || ! $doctor->is_active) {
            throw ValidationException::withMessages([
                'doctor_id' => ['Dokter yang dipilih tidak valid atau sedang nonaktif.'],
            ]);
        }
    }
}
