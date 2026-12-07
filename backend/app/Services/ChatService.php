<?php

namespace App\Services;

use App\Events\ConversationUpdated;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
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
                'owner_id'        => (int) $data['owner_id'],
                'doctor_id'       => $doctorId,
                'subject'         => isset($data['subject']) && trim((string) $data['subject']) !== ''
                    ? trim((string) $data['subject'])
                    : null,
                'status'          => 'open',
                'last_message_at' => $initialBody !== '' ? $now : null,
            ]);

            $initialMessage = null;

            if ($initialBody !== '') {
                $initialMessage = $conversation->messages()->create([
                    'sender_type'     => 'staff',
                    'sender_id'       => $actor->id,
                    'body'            => $initialBody,
                    'attachment_path' => null,
                    'read_at'         => $now,
                ]);
            }

            return [
                'conversation' => $conversation->refresh(),
                'message'      => $initialMessage,
            ];
        });

        ConversationUpdated::dispatch($result['conversation'], 'created');

        if ($result['message'] !== null) {
            $result['message']->load(['sender', 'conversation']);
            MessageSent::dispatch($result['message']);
        }

        return $result['conversation'];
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

        $senderType = $data['sender_type'] ?? 'staff';
        $storedPath = null;

        try {
            $message = DB::transaction(function () use (
                $conversation,
                $actor,
                $body,
                $senderType,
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
                    $storedPath = Storage::disk('public')->putFile('chat-attachments/' . $locked->id, $attachment);
                }

                $createdMessage = $locked->messages()->create([
                    'sender_type'     => $senderType,
                    'sender_id'       => $senderType === 'staff' ? $actor->id : null,
                    'body'            => $body,
                    'attachment_path' => is_string($storedPath) && $storedPath !== '' ? $storedPath : null,
                    'read_at'         => $senderType === 'staff' ? now() : null,
                ]);

                $locked->update([
                    'last_message_at' => $createdMessage->created_at ?? now(),
                ]);

                return $createdMessage;
            });
        } catch (Throwable $exception) {
            if (is_string($storedPath) && $storedPath !== '') {
                Storage::disk('public')->delete($storedPath);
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
        $this->assertCanAccess($actor, $conversation);

        if ($conversation->status !== $status) {
            $conversation->update(['status' => $status]);
            $conversation = $conversation->fresh();
            ConversationUpdated::dispatch($conversation, 'status_changed');

            return $conversation;
        }

        return $conversation->fresh();
    }

    public function assignDoctor(Conversation $conversation, ?int $doctorId, User $actor): Conversation
    {
        if ($actor->role !== 'admin') {
            throw new AuthorizationException('Hanya admin yang dapat menetapkan atau memindahkan dokter pada percakapan.');
        }

        if ($doctorId !== null) {
            $this->assertActiveDoctor($doctorId);
        }

        $previousDoctorId = $conversation->doctor_id !== null ? (int) $conversation->doctor_id : null;
        $conversation->update(['doctor_id' => $doctorId]);
        $updated = $conversation->fresh();

        ConversationUpdated::dispatch($updated, 'doctor_assigned', $previousDoctorId);

        return $updated;
    }

    public function deleteConversation(Conversation $conversation, User $actor): void
    {
        if ($actor->role !== 'admin') {
            throw new AuthorizationException('Hanya admin yang dapat menghapus percakapan.');
        }

        $attachmentPaths = $conversation->messages()
            ->whereNotNull('attachment_path')
            ->pluck('attachment_path')
            ->filter(fn ($path) => is_string($path) && $path !== '' && ! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://'))
            ->values()
            ->all();

        DB::transaction(function () use ($conversation): void {
            $conversation->delete();
        });

        if (! empty($attachmentPaths)) {
            Storage::disk('public')->delete($attachmentPaths);
        }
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
