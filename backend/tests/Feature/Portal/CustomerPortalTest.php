<?php

namespace Tests\Feature\Portal;

use App\Events\ConversationUpdated;
use App\Events\MessageSent;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\MedicalRecord;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): static
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('test')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_customer_can_register_and_does_not_appear_in_admin_staff_list(): void
    {
        $admin = User::factory()->admin()->create();

        $res = $this->postJson('/api/v1/auth/register', [
            'name' => 'Budi Customer',
            'email' => 'BUDI.Customer@Example.com',
            'phone' => '081234567890',
            'address' => 'Jl. Mawar No. 5',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonPath('user.email', 'budi.customer@example.com');

        $this->assertNotEmpty($res->json('token'));
        $this->assertNotNull($res->json('user.owner_id'));

        $this->assertDatabaseHas('users', [
            'email' => 'budi.customer@example.com',
            'role' => 'customer',
        ]);
        $this->assertDatabaseHas('owners', [
            'email' => 'budi.customer@example.com',
            'phone' => '081234567890',
        ]);

        // Duplicate registration -> 422
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Budi Lagi',
            'email' => 'budi.customer@example.com',
            'phone' => '081299999999',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);

        // Admin staff list must exclude role=customer
        $staffRes = $this->authAs($admin)->getJson('/api/v1/users')->assertStatus(200);
        $roles = collect($staffRes->json('data'))->pluck('role')->all();
        $this->assertNotContains('customer', $roles);
    }

    public function test_owner_is_blocked_from_staff_endpoints_and_other_owners_data(): void
    {
        $ownerUserA = User::factory()->customer()->create();
        $ownerA = Owner::factory()->create(['user_id' => $ownerUserA->id]);

        $ownerUserB = User::factory()->customer()->create();
        $ownerB = Owner::factory()->create(['user_id' => $ownerUserB->id]);
        $petB = Pet::factory()->create(['owner_id' => $ownerB->id]);
        $doctor = User::factory()->doctor()->create();
        $bookingB = Booking::factory()->create([
            'pet_id' => $petB->id,
            'owner_id' => $ownerB->id,
            'doctor_id' => $doctor->id,
            'status' => 'done',
        ]);
        $emrB = MedicalRecord::factory()->create([
            'booking_id' => $bookingB->id,
            'pet_id' => $petB->id,
            'doctor_id' => $doctor->id,
        ]);
        $convB = Conversation::factory()->create([
            'owner_id' => $ownerB->id,
            'doctor_id' => $doctor->id,
        ]);

        // Staff endpoints -> 403
        $this->authAs($ownerUserA)->getJson('/api/v1/owners')->assertStatus(403);
        $this->authAs($ownerUserA)->getJson('/api/v1/users')->assertStatus(403);
        $this->authAs($ownerUserA)->getJson('/api/v1/dashboard/summary')->assertStatus(403);
        $this->authAs($ownerUserA)->getJson('/api/v1/reservations')->assertStatus(403);

        // Other owner's data -> 403 (anti-IDOR)
        $this->authAs($ownerUserA)->putJson("/api/v1/portal/pets/{$petB->id}", ['name' => 'Hacked'])->assertStatus(403);
        $this->authAs($ownerUserA)->deleteJson("/api/v1/portal/bookings/{$bookingB->id}")->assertStatus(403);
        $this->authAs($ownerUserA)->getJson("/api/v1/portal/medical-records/{$emrB->id}")->assertStatus(403);
        $this->authAs($ownerUserA)->getJson("/api/v1/portal/conversations/{$convB->id}")->assertStatus(403);
    }

    public function test_full_customer_portal_lifecycle_pets_booking_emr_and_chat(): void
    {
        Storage::fake('local');
        Event::fake([MessageSent::class, ConversationUpdated::class]);

        $doctor = User::factory()->doctor()->create(['is_active' => true]);
        $service = Service::factory()->create(['duration_minutes' => 30, 'price' => 150000, 'is_active' => true]);

        // 1. Register
        $regRes = $this->postJson('/api/v1/auth/register', [
            'name' => 'Sinta Pemilik',
            'email' => 'sinta.owner@example.com',
            'phone' => '081355556666',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertStatus(201);

        $token = $regRes->json('token');
        $headers = ['Authorization' => 'Bearer '.$token];

        // 2. Add pet
        $petRes = $this->withHeaders($headers)->postJson('/api/v1/portal/pets', [
            'name' => 'Mochi',
            'species' => 'cat',
            'gender' => 'female',
            'weight' => 3.5,
        ])->assertStatus(201);
        $petId = $petRes->json('data.id');

        // 3. Create self-service booking
        $futureDate = now()->addDays(2)->format('Y-m-d');
        $bookingRes = $this->withHeaders($headers)->postJson('/api/v1/portal/bookings', [
            'pet_id' => $petId,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $futureDate,
            'start_time' => '10:00',
            'complaint' => 'Vaksin tahunan',
        ])->assertStatus(201);
        $bookingId = $bookingRes->json('data.id');

        // 4. Start consultation conversation & send attachment as owner
        $convRes = $this->withHeaders($headers)->postJson('/api/v1/portal/conversations', [
            'subject' => 'Tanya persiapan vaksin',
            'initial_message' => 'Apakah Mochi perlu puasa sebelum vaksin?',
        ])->assertStatus(201);
        $convId = $convRes->json('data.id');

        $photo = UploadedFile::fake()->image('mochi.png');
        $msgRes = $this->withHeaders($headers)->post("/api/v1/portal/conversations/{$convId}/messages", [
            'body' => 'Ini foto kondisi Mochi hari ini.',
            'attachment' => $photo,
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $msgRes->assertJsonPath('data.sender_type', 'owner');
        $msgId = $msgRes->json('data.id');
        $this->withHeaders($headers)
            ->get("/api/v1/portal/conversations/{$convId}/messages/{$msgId}/attachment")
            ->assertStatus(200);

        // 5. Doctor completes EMR with private attachment -> owner can read & download via portal
        $storedPath = Storage::disk('local')->putFile('medical-records/'.$petId, UploadedFile::fake()->create('lab.pdf', 40, 'application/pdf'));
        $record = MedicalRecord::factory()->create([
            'booking_id' => $bookingId,
            'pet_id' => $petId,
            'doctor_id' => $doctor->id,
            'attachments' => [$storedPath],
        ]);

        $this->withHeaders($headers)
            ->getJson("/api/v1/portal/medical-records/{$record->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.attachments.0', route('portal.medical-records.attachments.show', [
                'medicalRecord' => $record->id,
                'index' => 0,
            ]));

        $this->withHeaders($headers)
            ->get("/api/v1/portal/medical-records/{$record->id}/attachments/0")
            ->assertStatus(200);

        // 6. Cancel pending booking
        $this->withHeaders($headers)
            ->deleteJson("/api/v1/portal/bookings/{$bookingId}")
            ->assertStatus(200);
    }

    public function test_customer_can_upload_update_remove_own_pet_photo_and_cannot_access_other_owners_pet_photo(): void
    {
        Storage::fake('local');

        $customerA = User::factory()->customer()->create();
        Owner::factory()->create(['user_id' => $customerA->id]);

        $customerB = User::factory()->customer()->create();
        Owner::factory()->create(['user_id' => $customerB->id]);

        // Customer A uploads pet with photo
        $createRes = $this->authAs($customerA)->post('/api/v1/portal/pets', [
            'name' => 'Luna',
            'species' => 'cat',
            'gender' => 'female',
            'photo' => UploadedFile::fake()->image('luna.png', 250, 250),
        ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201);
        $petId = $createRes->json('data.id');
        $pet = Pet::findOrFail($petId);

        $this->assertNotNull($pet->photo_path);
        Storage::disk('local')->assertExists($pet->photo_path);
        $this->assertStringContainsString("/api/v1/portal/pets/{$petId}/photo", (string) $createRes->json('data.photo_url'));

        // Customer A can access own pet photo
        $this->authAs($customerA)->get("/api/v1/portal/pets/{$petId}/photo")
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Customer B is blocked from Customer A's pet photo (anti-IDOR)
        $this->authAs($customerB)->get("/api/v1/portal/pets/{$petId}/photo")
            ->assertStatus(403);

        // Customer A rejects non-image upload (422)
        $this->authAs($customerA)->post("/api/v1/portal/pets/{$petId}", [
            '_method' => 'PUT',
            'photo' => UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);

        // Customer A removes photo
        $oldPath = $pet->photo_path;
        $this->authAs($customerA)->putJson("/api/v1/portal/pets/{$petId}", [
            'remove_photo' => true,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.photo_url', null);

        $pet->refresh();
        $this->assertNull($pet->photo_path);
        Storage::disk('local')->assertMissing($oldPath);
    }
}
