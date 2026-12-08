<?php

namespace Tests\Feature\Integration;

use App\Events\ConversationUpdated;
use App\Events\MessageSent;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\MedicalRecord;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClinicWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function loginAndGetToken(string $email, string $password = 'password'): string
    {
        $this->app['auth']->forgetGuards();

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => $email,
            'password' => $password,
        ]);

        $response->assertStatus(200)->assertJsonStructure(['token', 'user']);

        return (string) $response->json('token');
    }

    private function withBearer(string $token): self
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_full_clinical_lifecycle_from_registration_to_emr_dashboard_and_chat(): void
    {
        Storage::fake('local');
        Event::fake([MessageSent::class, ConversationUpdated::class]);

        // 1. Healthcheck endpoint
        $this->getJson('/api/ping')
            ->assertStatus(200)
            ->assertJson(['message' => 'pong', 'app' => 'PetCare API']);

        // 2. Seed staff accounts and log in as Admin
        $admin = User::factory()->admin()->create([
            'email'    => 'admin.e2e@petcare.id',
            'password' => Hash::make('password'),
        ]);
        $doctor = User::factory()->doctor()->create([
            'email'          => 'doctor.e2e@petcare.id',
            'password'       => Hash::make('password'),
            'specialization' => 'Bedah & Penyakit Dalam',
        ]);

        $adminToken = $this->loginAndGetToken($admin->email);

        // 3. Admin creates Master Data (Owner, Pet, Service, Room)
        $ownerRes = $this->withBearer($adminToken)->postJson('/api/v1/owners', [
            'name'    => 'Budi Santoso',
            'phone'   => '081234567899',
            'email'   => 'BUDI@EXAMPLE.COM',
            'address' => 'Jl. Veteran No. 10',
        ])->assertStatus(201);
        $ownerId = $ownerRes->json('data.id');
        $this->assertSame('budi@example.com', $ownerRes->json('data.email'));

        $petRes = $this->withBearer($adminToken)->postJson('/api/v1/pets', [
            'owner_id' => $ownerId,
            'name'     => 'Milo',
            'species'  => 'cat',
            'breed'    => 'British Shorthair',
            'gender'   => 'male',
            'weight'   => 4.8,
        ])->assertStatus(201);
        $petId = $petRes->json('data.id');

        $serviceRes = $this->withBearer($adminToken)->postJson('/api/v1/services', [
            'name'             => 'Sterilisasi Kucing Jantan',
            'category'         => 'Bedah',
            'price'            => 250000,
            'duration_minutes' => 60,
            'is_active'        => true,
        ])->assertStatus(201);
        $serviceId = $serviceRes->json('data.id');

        $roomRes = $this->withBearer($adminToken)->postJson('/api/v1/rooms', [
            'name'      => 'Ruang Operasi 1',
            'type'      => 'Surgery',
            'is_active' => true,
        ])->assertStatus(201);
        $roomId = $roomRes->json('data.id');

        // 4. Admin creates Booking + verifies schedule conflict detection
        $today = now()->format('Y-m-d');

        $bookingRes = $this->withBearer($adminToken)->postJson('/api/v1/bookings', [
            'pet_id'       => $petId,
            'service_id'   => $serviceId,
            'doctor_id'    => $doctor->id,
            'booking_date' => $today,
            'start_time'   => '09:00',
            'complaint'    => 'Jadwal sterilisasi rutin',
        ])->assertStatus(201);
        $bookingId = $bookingRes->json('data.id');
        $this->assertStringStartsWith('BK-', (string) $bookingRes->json('data.code'));

        // Overlapping booking for same doctor -> 422
        $this->withBearer($adminToken)->postJson('/api/v1/bookings', [
            'pet_id'       => $petId,
            'service_id'   => $serviceId,
            'doctor_id'    => $doctor->id,
            'booking_date' => $today,
            'start_time'   => '09:30',
        ])->assertStatus(422);

        // 5. Admin creates Room Reservation linked to Booking + checks availability & conflict
        $reservationRes = $this->withBearer($adminToken)->postJson('/api/v1/reservations', [
            'room_id'    => $roomId,
            'booking_id' => $bookingId,
            'start_at'   => "{$today} 09:00:00",
            'end_at'     => "{$today} 10:00:00",
            'notes'      => 'Persiapan meja bedah steril',
        ])->assertStatus(201);
        $reservationId = $reservationRes->json('data.id');

        $this->withBearer($adminToken)
            ->getJson("/api/v1/reservations/availability?date={$today}&room_id={$roomId}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.0.slots');

        // Overlapping reservation in same room -> 422
        $this->withBearer($adminToken)->postJson('/api/v1/reservations', [
            'room_id'  => $roomId,
            'start_at' => "{$today} 09:30:00",
            'end_at'   => "{$today} 10:30:00",
        ])->assertStatus(422);

        // 6. Progress Booking & Reservation states
        $this->withBearer($adminToken)
            ->patchJson("/api/v1/bookings/{$bookingId}/status", ['status' => 'confirmed'])
            ->assertStatus(200);
        $this->withBearer($adminToken)
            ->patchJson("/api/v1/bookings/{$bookingId}/status", ['status' => 'in_progress'])
            ->assertStatus(200);
        $this->withBearer($adminToken)
            ->patchJson("/api/v1/reservations/{$reservationId}/status", ['status' => 'in_use'])
            ->assertStatus(200);

        // Admin cannot create Medical Record -> 403
        $this->withBearer($adminToken)->postJson('/api/v1/medical-records', [
            'booking_id' => $bookingId,
            'diagnosis'  => 'Unauthorized admin EMR',
            'treatment'  => 'Blocked',
        ])->assertStatus(403);

        // 7. Doctor logs in & writes EMR with attachment + auto-complete booking & reservation
        $doctorToken = $this->loginAndGetToken($doctor->email);
        $labFile = UploadedFile::fake()->create('hasil-darah.pdf', 120, 'application/pdf');

        $emrRes = $this->withBearer($doctorToken)->post('/api/v1/medical-records', [
            'booking_id'       => $bookingId,
            'diagnosis'        => 'Sehat, layak tindakan sterilisasi',
            'treatment'        => 'Orchiectomy dengan anestesi inhalasi',
            'prescription'     => 'Antibiotik oral 5 hari & collar pelindung',
            'weight_at_visit'  => 5.2,
            'follow_up_date'   => now()->addDays(7)->format('Y-m-d'),
            'complete_booking' => 1,
            'attachment_files' => [$labFile],
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $record = MedicalRecord::findOrFail($emrRes->json('data.id'));
        $this->assertNotEmpty($record->attachments);
        Storage::disk('local')->assertExists($record->attachments[0]);

        // Verify synchronized states across Pet, Booking, and Reservation
        $this->assertSame(5.2, (float) Pet::findOrFail($petId)->weight);
        $this->assertSame('done', Booking::findOrFail($bookingId)->status);
        $this->assertSame('finished', Reservation::findOrFail($reservationId)->status);

        // 8. Verify Dashboard reflects the completed visit & revenue immediately
        $this->withBearer($adminToken)
            ->getJson("/api/v1/dashboard/summary?date={$today}")
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'scope'    => 'clinic',
                    'bookings' => ['today' => 1],
                    'revenue'  => ['today_completed' => 250000],
                ],
            ]);

        $this->withBearer($adminToken)
            ->getJson('/api/v1/dashboard/top-treatments?limit=5')
            ->assertStatus(200)
            ->assertJsonPath('data.items.0.service_id', $serviceId);

        $this->withBearer($adminToken)
            ->getJson('/api/v1/dashboard/species-distribution')
            ->assertStatus(200)
            ->assertJsonPath('data.total_pets', 1);

        // 9. Verify Post-Visit Consultation Chat Lifecycle
        $convRes = $this->withBearer($doctorToken)->postJson('/api/v1/conversations', [
            'owner_id'        => $ownerId,
            'subject'         => 'Pemantauan pasca sterilisasi Milo',
            'initial_message' => 'Halo Pak Budi, kondisi Milo stabil pasca tindakan.',
        ])->assertStatus(201);
        $convId = $convRes->json('data.id');

        // Simulate incoming owner reply in DB (staff endpoint blocks owner spoofing) & verify read receipt
        \App\Models\Message::create([
            'conversation_id' => $convId,
            'sender_type'     => 'owner',
            'sender_id'       => null,
            'body'            => 'Terima kasih Dok, sudah mulai makan lagi.',
            'read_at'         => null,
        ]);

        $this->withBearer($doctorToken)
            ->patchJson("/api/v1/conversations/{$convId}/read")
            ->assertStatus(200)
            ->assertJson(['marked_count' => 1, 'data' => ['unread_count' => 0]]);

        $this->withBearer($doctorToken)
            ->patchJson("/api/v1/conversations/{$convId}/status", ['status' => 'closed'])
            ->assertStatus(200)
            ->assertJson(['data' => ['status' => 'closed']]);

        $this->withBearer($doctorToken)->postJson("/api/v1/conversations/{$convId}/messages", [
            'body' => 'Pesan setelah ditutup harus ditolak',
        ])->assertStatus(422);

        Event::assertDispatched(MessageSent::class);
        Event::assertDispatched(ConversationUpdated::class);

        // 10. Relational integrity guards (409 Conflict) prevent deleting linked records
        $this->withBearer($adminToken)->deleteJson("/api/v1/owners/{$ownerId}")->assertStatus(409);
        $this->withBearer($adminToken)->deleteJson("/api/v1/pets/{$petId}")->assertStatus(409);
        $this->withBearer($adminToken)->deleteJson("/api/v1/services/{$serviceId}")->assertStatus(409);
        $this->withBearer($adminToken)->deleteJson("/api/v1/rooms/{$roomId}")->assertStatus(409);
        $this->withBearer($adminToken)->deleteJson("/api/v1/users/{$doctor->id}")->assertStatus(409);
        $this->withBearer($adminToken)->deleteJson("/api/v1/reservations/{$reservationId}")->assertStatus(409);

        // 11. Logout revokes active bearer token
        $this->withBearer($doctorToken)->postJson('/api/v1/auth/logout')->assertStatus(200);
        $this->withBearer($doctorToken)->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_cross_role_rbac_isolation_across_all_modules(): void
    {
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();

        $owner = Owner::factory()->create();
        $pet = Pet::factory()->create(['owner_id' => $owner->id]);
        $service = Service::factory()->create(['is_active' => true]);
        $room = Room::factory()->create(['is_active' => true]);

        $bookingA = Booking::factory()->create([
            'pet_id'     => $pet->id,
            'owner_id'   => $owner->id,
            'service_id' => $service->id,
            'doctor_id'  => $doctorA->id,
            'status'     => 'in_progress',
        ]);

        $reservation = Reservation::factory()->create([
            'room_id'    => $room->id,
            'booking_id' => $bookingA->id,
            'status'     => 'reserved',
        ]);

        $conversationA = Conversation::factory()->create([
            'owner_id'  => $owner->id,
            'doctor_id' => $doctorA->id,
            'status'    => 'open',
        ]);

        $tokenB = $doctorB->createToken('web')->plainTextToken;

        // Admin-only routes blocked for doctor -> 403
        $this->withBearer($tokenB)->getJson('/api/v1/users')->assertStatus(403);
        $this->withBearer($tokenB)->postJson('/api/v1/services', [
            'name'             => 'Illegal Service',
            'category'         => 'Test',
            'price'            => 10000,
            'duration_minutes' => 15,
        ])->assertStatus(403);
        $this->withBearer($tokenB)->deleteJson("/api/v1/owners/{$owner->id}")->assertStatus(403);
        $this->withBearer($tokenB)->deleteJson("/api/v1/pets/{$pet->id}")->assertStatus(403);
        $this->withBearer($tokenB)->deleteJson("/api/v1/reservations/{$reservation->id}")->assertStatus(403);
        $this->withBearer($tokenB)->deleteJson("/api/v1/conversations/{$conversationA->id}")->assertStatus(403);

        // Cross-doctor resource access blocked -> 403
        $this->withBearer($tokenB)->getJson("/api/v1/bookings/{$bookingA->id}")->assertStatus(403);
        $this->withBearer($tokenB)->postJson('/api/v1/medical-records', [
            'booking_id' => $bookingA->id,
            'diagnosis'  => 'Illegal cross-doctor EMR',
            'treatment'  => 'Blocked',
        ])->assertStatus(403);
        $this->withBearer($tokenB)->getJson("/api/v1/conversations/{$conversationA->id}")->assertStatus(403);
        $this->withBearer($tokenB)->postJson("/api/v1/conversations/{$conversationA->id}/messages", [
            'body' => 'Illegal cross-doctor reply',
        ])->assertStatus(403);

        // Dashboard spoofing ?doctor_id={doctorA->id} stays scoped to Doctor B
        $this->withBearer($tokenB)
            ->getJson("/api/v1/dashboard/summary?doctor_id={$doctorA->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.scope', 'doctor')
            ->assertJsonPath('data.bookings.period_total', 0);
    }

    public function test_deactivating_staff_immediately_revokes_access_across_all_modules(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();

        $adminToken = $admin->createToken('web')->plainTextToken;
        $doctorToken = $doctor->createToken('web')->plainTextToken;

        $this->withBearer($doctorToken)->getJson('/api/v1/auth/me')->assertStatus(200);
        $this->withBearer($doctorToken)->getJson('/api/v1/bookings')->assertStatus(200);

        // Admin deactivates doctor -> tokens pruned immediately
        $this->withBearer($adminToken)
            ->patchJson("/api/v1/users/{$doctor->id}", ['is_active' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.is_active', false);

        // Existing doctor token is now rejected across protected modules
        $this->withBearer($doctorToken)->getJson('/api/v1/auth/me')->assertStatus(401);
        $this->withBearer($doctorToken)->getJson('/api/v1/bookings')->assertStatus(401);
        $this->withBearer($doctorToken)->getJson('/api/v1/conversations')->assertStatus(401);
        $this->withBearer($doctorToken)->getJson('/api/v1/dashboard/summary')->assertStatus(401);
    }
}
