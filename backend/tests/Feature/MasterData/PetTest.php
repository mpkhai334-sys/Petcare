<?php

namespace Tests\Feature\MasterData;

use App\Models\Booking;
use App\Models\MedicalRecord;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PetTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_unauthenticated_user_cannot_access_pets(): void
    {
        $this->getJson('/api/v1/pets')->assertStatus(401);
    }

    public function test_can_list_and_filter_pets_by_search_owner_species_and_gender(): void
    {
        $doctor = User::factory()->doctor()->create();
        $ownerA = Owner::factory()->create(['name' => 'Andi Wijaya']);
        $ownerB = Owner::factory()->create(['name' => 'Siti Aminah']);

        $matchPet = Pet::factory()->create([
            'owner_id' => $ownerA->id,
            'name' => 'Bruno',
            'species' => 'dog',
            'breed' => 'Golden Retriever',
            'gender' => 'male',
        ]);
        Pet::factory()->create([
            'owner_id' => $ownerB->id,
            'name' => 'Mochi',
            'species' => 'cat',
            'breed' => 'Persian',
            'gender' => 'female',
        ]);

        $this->authAs($doctor)
            ->getJson("/api/v1/pets?search=Andi&owner_id={$ownerA->id}&species=dog&gender=male")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson([
                'data' => [
                    [
                        'id' => $matchPet->id,
                        'name' => 'Bruno',
                        'owner_id' => $ownerA->id,
                        'owner' => ['name' => 'Andi Wijaya'],
                    ],
                ],
            ]);
    }

    public function test_admin_and_doctor_can_create_and_show_pet(): void
    {
        $doctor = User::factory()->doctor()->create();
        $owner = Owner::factory()->create();

        $createResponse = $this->authAs($doctor)->postJson('/api/v1/pets', [
            'owner_id' => $owner->id,
            'name' => 'Coco',
            'species' => 'cat',
            'breed' => 'Maine Coon',
            'gender' => 'female',
            'birth_date' => '2024-05-01',
            'weight' => 4.25,
            'notes' => 'Alergi ayam',
        ]);

        $createResponse->assertStatus(201)
            ->assertJson([
                'message' => 'Data hewan berhasil ditambahkan.',
                'data' => [
                    'name' => 'Coco',
                    'species' => 'cat',
                    'birth_date' => '2024-05-01',
                    'weight' => 4.25,
                    'owner' => ['id' => $owner->id],
                ],
            ]);

        $petId = $createResponse->json('data.id');

        $this->authAs($doctor)->getJson("/api/v1/pets/{$petId}")
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $petId,
                    'name' => 'Coco',
                ],
            ]);
    }

    public function test_pet_validation_rejects_invalid_inputs(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)->postJson('/api/v1/pets', [
            'owner_id' => 99999,
            'name' => '',
            'species' => 'bird',
            'gender' => 'unknown',
            'birth_date' => now()->addDays(5)->format('Y-m-d'),
            'weight' => 0,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['owner_id', 'name', 'species', 'gender', 'birth_date', 'weight']);
    }

    public function test_partial_update_preserves_existing_fields(): void
    {
        $doctor = User::factory()->doctor()->create();
        $pet = Pet::factory()->create(['name' => 'Rocky', 'species' => 'dog', 'weight' => 12.5]);

        $this->authAs($doctor)->patchJson("/api/v1/pets/{$pet->id}", [
            'weight' => 13.0,
        ])
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'name' => 'Rocky',
                    'species' => 'dog',
                    'weight' => 13.0,
                ],
            ]);
    }

    public function test_doctor_cannot_delete_pet(): void
    {
        $doctor = User::factory()->doctor()->create();
        $pet = Pet::factory()->create();

        $this->authAs($doctor)->deleteJson("/api/v1/pets/{$pet->id}")
            ->assertStatus(403);
    }

    public function test_admin_can_delete_unused_pet_and_gets_409_if_pet_has_booking(): void
    {
        $admin = User::factory()->admin()->create();
        $unusedPet = Pet::factory()->create();
        $petWithBooking = Pet::factory()->create();
        Booking::factory()->create([
            'pet_id' => $petWithBooking->id,
            'owner_id' => $petWithBooking->owner_id,
        ]);

        $this->authAs($admin)->deleteJson("/api/v1/pets/{$unusedPet->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('pets', ['id' => $unusedPet->id]);

        $this->authAs($admin)->deleteJson("/api/v1/pets/{$petWithBooking->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('pets', ['id' => $petWithBooking->id]);
    }

    public function test_admin_gets_409_when_deleting_pet_with_medical_record(): void
    {
        $admin = User::factory()->admin()->create();
        $petWithRecord = Pet::factory()->create();
        MedicalRecord::factory()->create(['pet_id' => $petWithRecord->id]);

        $this->authAs($admin)->deleteJson("/api/v1/pets/{$petWithRecord->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('pets', ['id' => $petWithRecord->id]);
    }

    public function test_staff_can_upload_view_replace_remove_and_cleanup_pet_photo(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();
        $customer = User::factory()->customer()->create();
        $owner = Owner::factory()->create();

        // 1. Create pet with photo
        $createRes = $this->authAs($doctor)->post('/api/v1/pets', [
            'owner_id' => $owner->id,
            'name' => 'Mochi Foto',
            'species' => 'cat',
            'gender' => 'female',
            'photo' => UploadedFile::fake()->image('mochi.jpg', 300, 300),
        ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201);
        $petId = $createRes->json('data.id');
        $pet = Pet::findOrFail($petId);

        $this->assertNotNull($pet->photo_path);
        Storage::disk('local')->assertExists($pet->photo_path);
        $this->assertStringContainsString("/api/v1/pets/{$petId}/photo", (string) $createRes->json('data.photo_url'));

        // 2. Staff can fetch protected photo; customer is blocked (403)
        $this->authAs($doctor)->get("/api/v1/pets/{$petId}/photo")
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->authAs($customer)->get("/api/v1/pets/{$petId}/photo")
            ->assertStatus(403);

        // 3. Replace photo via POST + _method=PUT -> old file removed
        $firstPhotoPath = $pet->photo_path;
        $replaceRes = $this->authAs($doctor)->post("/api/v1/pets/{$petId}", [
            '_method' => 'PUT',
            'photo' => UploadedFile::fake()->image('mochi-new.webp', 300, 300),
        ], ['Accept' => 'application/json']);

        $replaceRes->assertStatus(200);
        $pet->refresh();
        $this->assertNotNull($pet->photo_path);
        $this->assertNotSame($firstPhotoPath, $pet->photo_path);
        Storage::disk('local')->assertMissing($firstPhotoPath);
        Storage::disk('local')->assertExists($pet->photo_path);

        // 4. Remove photo via remove_photo=1 -> file deleted & photo_url null
        $secondPhotoPath = $pet->photo_path;
        $removeRes = $this->authAs($doctor)->putJson("/api/v1/pets/{$petId}", [
            'remove_photo' => true,
        ]);

        $removeRes->assertStatus(200)
            ->assertJsonPath('data.photo_url', null);
        $pet->refresh();
        $this->assertNull($pet->photo_path);
        Storage::disk('local')->assertMissing($secondPhotoPath);

        $this->authAs($doctor)->getJson("/api/v1/pets/{$petId}/photo")
            ->assertStatus(404);

        // 5. Re-upload then delete pet -> photo cleaned up
        $this->authAs($doctor)->post("/api/v1/pets/{$petId}", [
            '_method' => 'PUT',
            'photo' => UploadedFile::fake()->image('mochi-final.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertStatus(200);

        $pet->refresh();
        $finalPhotoPath = $pet->photo_path;
        Storage::disk('local')->assertExists($finalPhotoPath);

        $this->authAs($admin)->deleteJson("/api/v1/pets/{$petId}")->assertStatus(200);
        Storage::disk('local')->assertMissing($finalPhotoPath);
    }

    public function test_pet_photo_validation_rejects_non_image_and_oversized_file(): void
    {
        Storage::fake('local');

        $doctor = User::factory()->doctor()->create();
        $owner = Owner::factory()->create();

        $this->authAs($doctor)->post('/api/v1/pets', [
            'owner_id' => $owner->id,
            'name' => 'Bad File',
            'species' => 'dog',
            'gender' => 'male',
            'photo' => UploadedFile::fake()->create('malware.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);

        $this->authAs($doctor)->post('/api/v1/pets', [
            'owner_id' => $owner->id,
            'name' => 'Huge Photo',
            'species' => 'dog',
            'gender' => 'male',
            'photo' => UploadedFile::fake()->image('huge.jpg')->size(3000),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);
    }
}
