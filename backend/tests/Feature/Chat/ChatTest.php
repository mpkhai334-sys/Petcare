<?php

namespace Tests\Feature\Chat;

use App\Events\ConversationUpdated;
use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Owner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_unauthenticated_and_inactive_users_cannot_access_chat_or_broadcast_auth(): void
    {
        $this->getJson('/api/v1/conversations')->assertStatus(401);
        $this->postJson('/api/v1/broadcasting/auth', [
            'channel_name' => 'private-conversations.1',
            'socket_id'    => '1234.5678',
        ])->assertStatus(401);

        $inactiveUser = User::factory()->doctor()->inactive()->create();

        $this->authAs($inactiveUser)->getJson('/api/v1/conversations')->assertStatus(403);
        $this->authAs($inactiveUser)->postJson('/api/v1/broadcasting/auth', [
            'channel_name' => 'private-conversations.1',
            'socket_id'    => '1234.5678',
        ])->assertStatus(403);
    }

    public function test_admin_and_doctor_conversation_listing_scoping_and_filters(): void
    {
        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create(['name' => 'Dr. Andi Pratama']);
        $doctorB = User::factory()->doctor()->create(['name' => 'Dr. Sari Dewi']);

        $ownerA = Owner::factory()->create(['name' => 'Budi Santoso', 'phone' => '081234567890']);
        $ownerB = Owner::factory()->create(['name' => 'Citra Lestari']);

        $convDoctorA = Conversation::factory()->create([
            'owner_id'        => $ownerA->id,
            'doctor_id'       => $doctorA->id,
            'subject'         => 'Konsultasi vaksin kucing',
            'status'          => 'open',
            'last_message_at' => now()->subMinutes(10),
        ]);
        Message::factory()->create([
            'conversation_id' => $convDoctorA->id,
            'sender_type'     => 'owner',
            'body'            => 'Dokter, kapan jadwal vaksin berikutnya?',
            'read_at'         => null,
        ]);

        $convUnassigned = Conversation::factory()->create([
            'owner_id'        => $ownerB->id,
            'doctor_id'       => null,
            'subject'         => 'Tanya jam buka klinik',
            'status'          => 'closed',
            'last_message_at' => now()->subMinutes(5),
        ]);

        $convDoctorB = Conversation::factory()->create([
            'owner_id'        => $ownerB->id,
            'doctor_id'       => $doctorB->id,
            'subject'         => 'Kontrol pasca operasi',
            'status'          => 'open',
            'last_message_at' => now(),
        ]);

        // Admin sees all 3 ordered by latest message desc
        $adminResponse = $this->authAs($admin)
            ->getJson('/api/v1/conversations')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'owner_id', 'doctor_id', 'subject', 'status',
                        'last_message_at', 'unread_count', 'owner', 'doctor', 'latest_message',
                    ],
                ],
                'links',
                'meta',
            ]);

        $this->assertSame([$convDoctorB->id, $convUnassigned->id, $convDoctorA->id], array_column($adminResponse->json('data'), 'id'));

        // Admin filters by unread_only, unassigned, status, and search
        $this->authAs($admin)
            ->getJson('/api/v1/conversations?unread_only=1&search=vaksin')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson([
                'data' => [
                    ['id' => $convDoctorA->id, 'unread_count' => 1],
                ],
            ]);

        $this->authAs($admin)
            ->getJson('/api/v1/conversations?doctor_id=unassigned&status=closed')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson(['data' => [['id' => $convUnassigned->id]]]);

        // Doctor A only sees own + unassigned conversations (never Doctor B's, even if spoofing ?doctor_id)
        $doctorResponse = $this->authAs($doctorA)
            ->getJson("/api/v1/conversations?doctor_id={$doctorB->id}")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $visibleIds = array_column($doctorResponse->json('data'), 'id');
        $this->assertNotContains($convDoctorB->id, $visibleIds);
        $this->assertContains($convDoctorA->id, $visibleIds);
        $this->assertContains($convUnassigned->id, $visibleIds);

        // Doctor B trying to view Doctor A's conversation or its messages -> 403
        $this->authAs($doctorB)->getJson("/api/v1/conversations/{$convDoctorA->id}")->assertStatus(403);
        $this->authAs($doctorB)->getJson("/api/v1/conversations/{$convDoctorA->id}/messages")->assertStatus(403);
    }

    public function test_create_conversation_with_initial_message_and_rbac_validation(): void
    {
        Event::fake([ConversationUpdated::class, MessageSent::class]);

        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $inactiveDoctor = User::factory()->doctor()->inactive()->create();
        $owner = Owner::factory()->create();

        // Admin creates conversation with initial_message
        $response = $this->authAs($admin)->postJson('/api/v1/conversations', [
            'owner_id'        => $owner->id,
            'doctor_id'       => $doctorA->id,
            'subject'         => 'Keluhan nafsu makan anjing',
            'initial_message' => 'Halo Bapak/Ibu, ada yang bisa kami bantu?',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'owner_id'       => $owner->id,
                    'doctor_id'      => $doctorA->id,
                    'status'         => 'open',
                    'unread_count'   => 0,
                    'latest_message' => [
                        'sender_type' => 'staff',
                        'sender_id'   => $admin->id,
                        'body'        => 'Halo Bapak/Ibu, ada yang bisa kami bantu?',
                    ],
                ],
            ]);

        $this->assertNotNull($response->json('data.last_message_at'));

        Event::assertDispatched(ConversationUpdated::class, fn (ConversationUpdated $event) => $event->action === 'created');
        Event::assertDispatched(MessageSent::class, fn (MessageSent $event) => $event->message->sender_id === $admin->id);

        // Doctor omits doctor_id -> defaults to self
        $this->authAs($doctorA)->postJson('/api/v1/conversations', [
            'owner_id' => $owner->id,
            'subject'  => 'Konsultasi mandiri',
        ])->assertStatus(201)->assertJson(['data' => ['doctor_id' => $doctorA->id]]);

        // Doctor cannot create conversation for another doctor -> 403
        $this->authAs($doctorA)->postJson('/api/v1/conversations', [
            'owner_id'  => $owner->id,
            'doctor_id' => $doctorB->id,
        ])->assertStatus(403);

        // Admin cannot assign inactive doctor or admin user as doctor_id -> 422
        $this->authAs($admin)->postJson('/api/v1/conversations', [
            'owner_id'  => $owner->id,
            'doctor_id' => $inactiveDoctor->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['doctor_id']);

        $this->authAs($admin)->postJson('/api/v1/conversations', [
            'owner_id'  => $owner->id,
            'doctor_id' => $admin->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['doctor_id']);
    }

    public function test_send_message_broadcasts_event_supports_attachment_and_blocks_closed_conversation(): void
    {
        Storage::fake('local');
        Event::fake([MessageSent::class]);

        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $conversation = Conversation::factory()->create([
            'doctor_id' => $doctorA->id,
            'status'    => 'open',
        ]);

        $file = UploadedFile::fake()->image('hasil-lab.png');

        $response = $this->authAs($doctorA)->post("/api/v1/conversations/{$conversation->id}/messages", [
            'body'       => 'Berikut hasil foto kondisi telinga pasien.',
            'attachment' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'conversation_id' => $conversation->id,
                    'sender_type'     => 'staff',
                    'sender_id'       => $doctorA->id,
                    'body'            => 'Berikut hasil foto kondisi telinga pasien.',
                ],
            ]);

        $storedMessage = Message::findOrFail($response->json('data.id'));
        $this->assertStringContainsString(
            '/api/v1/conversations/' . $conversation->id . '/messages/' . $storedMessage->id . '/attachment',
            (string) $response->json('data.attachment_url')
        );
        Storage::disk('local')->assertExists($storedMessage->attachment_path);

        Event::assertDispatched(MessageSent::class, function (MessageSent $event) use ($conversation, $doctorA, $storedMessage) {
            $channelNames = array_map(fn ($channel) => $channel->name, $event->broadcastOn());

            return $event->message->id === $storedMessage->id
                && $event->broadcastAs() === 'message.sent'
                && in_array('private-conversations.' . $conversation->id, $channelNames, true)
                && in_array('private-clinic.conversations', $channelNames, true)
                && in_array('private-doctors.' . $doctorA->id . '.conversations', $channelNames, true);
        });

        // Empty body without attachment or whitespace-only body -> 422
        $this->authAs($doctorA)->postJson("/api/v1/conversations/{$conversation->id}/messages", [
            'body' => '   ',
        ])->assertStatus(422)->assertJsonValidationErrors(['body']);

        // Other doctor cannot send message -> 403
        $this->authAs($doctorB)->postJson("/api/v1/conversations/{$conversation->id}/messages", [
            'body' => 'Intervensi ilegal',
        ])->assertStatus(403);

        // Closed conversation rejects new messages -> 422
        $conversation->update(['status' => 'closed']);
        $this->authAs($doctorA)->postJson("/api/v1/conversations/{$conversation->id}/messages", [
            'body' => 'Masih coba kirim ke chat tutup',
        ])->assertStatus(422)->assertJsonValidationErrors(['conversation']);
    }

    public function test_send_attachment_only_message_stores_empty_string_body(): void
    {
        Storage::fake('local');
        Event::fake([MessageSent::class]);

        $admin = User::factory()->admin()->create();
        $conversation = Conversation::factory()->create(['status' => 'open']);
        $file = UploadedFile::fake()->create('resep.pdf', 120, 'application/pdf');

        $response = $this->authAs($admin)->post("/api/v1/conversations/{$conversation->id}/messages", [
            'attachment' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'body' => '',
                ],
            ]);

        $message = Message::findOrFail($response->json('data.id'));
        $this->assertSame('', $message->body);
        Storage::disk('local')->assertExists($message->attachment_path);
    }

    public function test_mark_as_read_updates_owner_messages_and_broadcasts_update(): void
    {
        Event::fake([ConversationUpdated::class]);

        $doctor = User::factory()->doctor()->create();
        $conversation = Conversation::factory()->create(['doctor_id' => $doctor->id]);

        Message::factory()->count(2)->create([
            'conversation_id' => $conversation->id,
            'sender_type'     => 'owner',
            'read_at'         => null,
        ]);

        $this->authAs($doctor)->patchJson("/api/v1/conversations/{$conversation->id}/read")
            ->assertStatus(200)
            ->assertJson([
                'marked_count' => 2,
                'data'         => [
                    'id'           => $conversation->id,
                    'unread_count' => 0,
                ],
            ]);

        $this->assertSame(0, $conversation->messages()->whereNull('read_at')->count());
        Event::assertDispatched(ConversationUpdated::class, fn (ConversationUpdated $event) => $event->action === 'messages_read');

        // Calling again should return marked_count 0 without broadcasting duplicate update
        Event::fake([ConversationUpdated::class]);
        $this->authAs($doctor)->patchJson("/api/v1/conversations/{$conversation->id}/read")
            ->assertStatus(200)
            ->assertJson(['marked_count' => 0]);

        Event::assertNotDispatched(ConversationUpdated::class);
    }

    public function test_update_conversation_status_and_broadcast_update(): void
    {
        Event::fake([ConversationUpdated::class]);

        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $conversation = Conversation::factory()->create([
            'doctor_id' => $doctorA->id,
            'status'    => 'open',
        ]);

        $this->authAs($doctorB)->patchJson("/api/v1/conversations/{$conversation->id}/status", [
            'status' => 'closed',
        ])->assertStatus(403);

        $this->authAs($doctorA)->patchJson("/api/v1/conversations/{$conversation->id}/status", [
            'status' => 'closed',
        ])->assertStatus(200)->assertJson(['data' => ['status' => 'closed']]);

        $this->authAs($doctorA)->patchJson("/api/v1/conversations/{$conversation->id}/status", [
            'status' => 'open',
        ])->assertStatus(200)->assertJson(['data' => ['status' => 'open']]);

        Event::assertDispatchedTimes(ConversationUpdated::class, 2);
        Event::assertDispatched(ConversationUpdated::class, fn (ConversationUpdated $event) => $event->action === 'status_changed');
    }

    public function test_only_admin_can_assign_doctor_or_delete_conversation(): void
    {
        Storage::fake('local');
        Event::fake([ConversationUpdated::class]);

        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $inactiveDoctor = User::factory()->doctor()->inactive()->create();

        $conversation = Conversation::factory()->create([
            'doctor_id' => $doctorA->id,
        ]);

        $attachmentPath = UploadedFile::fake()->image('foto.jpg')->store('chat-attachments/' . $conversation->id, 'public');
        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_type'     => 'staff',
            'sender_id'       => $doctorA->id,
            'attachment_path' => $attachmentPath,
        ]);

        // Doctor cannot assign or delete -> 403
        $this->authAs($doctorA)->patchJson("/api/v1/conversations/{$conversation->id}/assign", [
            'doctor_id' => $doctorB->id,
        ])->assertStatus(403);
        $this->authAs($doctorA)->deleteJson("/api/v1/conversations/{$conversation->id}")->assertStatus(403);

        // Admin reassigns from Doctor A to Doctor B -> broadcasts to both doctors
        $this->authAs($admin)->patchJson("/api/v1/conversations/{$conversation->id}/assign", [
            'doctor_id' => $doctorB->id,
        ])->assertStatus(200)->assertJson(['data' => ['doctor_id' => $doctorB->id]]);

        Event::assertDispatched(ConversationUpdated::class, function (ConversationUpdated $event) use ($doctorA, $doctorB) {
            $channelNames = array_map(fn ($channel) => $channel->name, $event->broadcastOn());

            return $event->action === 'doctor_assigned'
                && in_array('private-doctors.' . $doctorA->id . '.conversations', $channelNames, true)
                && in_array('private-doctors.' . $doctorB->id . '.conversations', $channelNames, true);
        });

        // Admin cannot assign inactive doctor -> 422
        $this->authAs($admin)->patchJson("/api/v1/conversations/{$conversation->id}/assign", [
            'doctor_id' => $inactiveDoctor->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['doctor_id']);

        // Admin can unassign (null)
        $this->authAs($admin)->patchJson("/api/v1/conversations/{$conversation->id}/assign", [
            'doctor_id' => null,
        ])->assertStatus(200)->assertJson(['data' => ['doctor_id' => null]]);

        // Admin deletes conversation and removes attachment files
        $this->authAs($admin)->deleteJson("/api/v1/conversations/{$conversation->id}")->assertStatus(200);
        $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
        Storage::disk('local')->assertMissing($attachmentPath);
    }

    public function test_private_broadcast_channel_authorization_rules(): void
    {
        require base_path('routes/channels.php');

        $channels = Broadcast::getChannels();
        $convCallback = $channels->get('conversations.{conversationId}') ?? $channels->get('private-conversations.{conversationId}');
        $clinicCallback = $channels->get('clinic.conversations') ?? $channels->get('private-clinic.conversations');
        $doctorInboxCallback = $channels->get('doctors.{doctorId}.conversations') ?? $channels->get('private-doctors.{doctorId}.conversations');

        $this->assertNotNull($convCallback);
        $this->assertNotNull($clinicCallback);
        $this->assertNotNull($doctorInboxCallback);

        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $inactiveDoctor = User::factory()->doctor()->inactive()->create();

        $convA = Conversation::factory()->create(['doctor_id' => $doctorA->id]);
        $convUnassigned = Conversation::factory()->create(['doctor_id' => null]);

        // conversations.{conversationId}
        $this->assertTrue($convCallback($admin, $convA->id));
        $this->assertTrue($convCallback($doctorA, $convA->id));
        $this->assertFalse($convCallback($doctorB, $convA->id));
        $this->assertTrue($convCallback($doctorB, $convUnassigned->id));
        $this->assertFalse($convCallback($inactiveDoctor, $convUnassigned->id));
        $this->assertFalse($convCallback($admin, 999999));

        // clinic.conversations
        $this->assertTrue($clinicCallback($admin));
        $this->assertFalse($clinicCallback($doctorA));

        // doctors.{doctorId}.conversations
        $this->assertTrue($doctorInboxCallback($doctorA, $doctorA->id));
        $this->assertFalse($doctorInboxCallback($doctorB, $doctorA->id));
        $this->assertFalse($doctorInboxCallback($admin, $doctorA->id));
        $this->assertFalse($doctorInboxCallback($inactiveDoctor, $inactiveDoctor->id));
    }
}
