<?php

namespace Tests\Feature\Vaccination;

use App\Models\MedicalRecord;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use App\Models\VaccinationRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VaccinationRecordTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_unauthenticated_and_inactive_users_cannot_access_vaccinations(): void
    {
        $this->getJson('/api/v1/vaccinations')->assertStatus(401);

        $inactiveDoctor = User::factory()->doctor()->inactive()->create();
        $this->authAs($inactiveDoctor)->getJson('/api/v1/vaccinations')->assertStatus(403);
    }

    public function test_admin_and_doctor_can_list_filter_show_and_view_pet_vaccination_book(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create(['name' => 'Dr. Andi Pratama']);

        $owner = Owner::factory()->create();
        $pet = Pet::factory()->create(['owner_id' => $owner->id, 'name' => 'Milo']);
        $otherPet = Pet::factory()->create(['name' => 'Oreo']);

        VaccinationRecord::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
            'vaccine_name' => 'Rabies Booster',
            'administered_at' => now()->subDays(10)->format('Y-m-d'),
            'next_due_date' => now()->addMonths(11)->format('Y-m-d'),
            'batch_number' => 'VAC-RAB-001',
        ]);

        $pastRecord = VaccinationRecord::factory()->create([
            'pet_id' => $otherPet->id,
            'doctor_id' => $doctor->id,
            'vaccine_name' => 'Tricat Lama',
            'administered_at' => now()->subYears(2)->format('Y-m-d'),
            'next_due_date' => now()->subYear()->format('Y-m-d'),
            'batch_number' => 'VAC-OLD-999',
        ]);

        $this->authAs($admin)
            ->getJson("/api/v1/vaccinations?pet_id={$pet->id}&owner_id={$owner->id}&doctor_id={$doctor->id}&upcoming_only=1&search=Rabies")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'pet_id', 'doctor_id', 'medical_record_id', 'vaccine_name',
                        'administered_at', 'next_due_date', 'batch_number', 'notes',
                        'pet', 'doctor',
                    ],
                ],
                'meta',
            ]);

        $this->authAs($doctor)
            ->getJson("/api/v1/vaccinations/{$pastRecord->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.vaccine_name', 'Tricat Lama');

        $this->authAs($admin)
            ->getJson("/api/v1/pets/{$pet->id}/vaccinations")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_doctor_can_create_and_update_own_vaccination_record(): void
    {
        $doctor = User::factory()->doctor()->create();
        $otherDoctor = User::factory()->doctor()->create();
        $pet = Pet::factory()->create();
        $medicalRecord = MedicalRecord::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
        ]);

        $administeredAt = now()->subDays(2)->format('Y-m-d');
        $nextDueDate = now()->addMonths(6)->format('Y-m-d');

        $createResponse = $this->authAs($doctor)
            ->postJson('/api/v1/vaccinations', [
                'pet_id' => $pet->id,
                'medical_record_id' => $medicalRecord->id,
                'vaccine_name' => 'Tricat (FVRCP)',
                'administered_at' => $administeredAt,
                'next_due_date' => $nextDueDate,
                'batch_number' => 'BATCH-2026-A1',
                'notes' => 'Tidak ada reaksi alergi setelah observasi.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.vaccine_name', 'Tricat (FVRCP)')
            ->assertJsonPath('data.doctor_id', $doctor->id);

        $recordId = $createResponse->json('data.id');

        $this->authAs($doctor)
            ->putJson("/api/v1/vaccinations/{$recordId}", [
                'batch_number' => 'BATCH-2026-A2',
                'notes' => 'Pembaruan nomor batch resmi.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.batch_number', 'BATCH-2026-A2');

        // Another doctor cannot update or delete
        $this->authAs($otherDoctor)
            ->putJson("/api/v1/vaccinations/{$recordId}", [
                'vaccine_name' => 'Unauthorized Change',
            ])
            ->assertStatus(403);

        $this->authAs($otherDoctor)
            ->deleteJson("/api/v1/vaccinations/{$recordId}")
            ->assertStatus(403);
    }

    public function test_admin_cannot_create_or_update_but_can_delete_vaccination_record(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();
        $pet = Pet::factory()->create();

        $this->authAs($admin)
            ->postJson('/api/v1/vaccinations', [
                'pet_id' => $pet->id,
                'vaccine_name' => 'Rabies',
                'administered_at' => now()->format('Y-m-d'),
            ])
            ->assertStatus(403);

        $record = VaccinationRecord::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
        ]);

        $this->authAs($admin)
            ->putJson("/api/v1/vaccinations/{$record->id}", ['vaccine_name' => 'Edited'])
            ->assertStatus(403);

        $this->authAs($admin)
            ->deleteJson("/api/v1/vaccinations/{$record->id}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Catatan vaksinasi berhasil dihapus.');
    }

    public function test_validation_rejects_invalid_dates_or_mismatched_medical_record_pet(): void
    {
        $doctor = User::factory()->doctor()->create();
        $petA = Pet::factory()->create();
        $petB = Pet::factory()->create();
        $emrOfPetB = MedicalRecord::factory()->create(['pet_id' => $petB->id, 'doctor_id' => $doctor->id]);

        $today = now()->format('Y-m-d');

        $this->authAs($doctor)
            ->postJson('/api/v1/vaccinations', [
                'pet_id' => $petA->id,
                'vaccine_name' => 'Rabies',
                'administered_at' => $today,
                'next_due_date' => $today,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['next_due_date']);

        $this->authAs($doctor)
            ->postJson('/api/v1/vaccinations', [
                'pet_id' => $petA->id,
                'medical_record_id' => $emrOfPetB->id,
                'vaccine_name' => 'Rabies',
                'administered_at' => $today,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['medical_record_id']);
    }

    public function test_customer_portal_scopes_vaccinations_strictly_to_own_pets_and_blocks_staff_route(): void
    {
        $ownerUser = User::factory()->customer()->create();
        $owner = Owner::factory()->create(['user_id' => $ownerUser->id]);
        $myPet = Pet::factory()->create(['owner_id' => $owner->id, 'name' => 'Ciko']);

        $otherOwner = Owner::factory()->create();
        $otherPet = Pet::factory()->create(['owner_id' => $otherOwner->id, 'name' => 'Shadow']);

        $myVaccine = VaccinationRecord::factory()->create([
            'pet_id' => $myPet->id,
            'vaccine_name' => 'Rabies Ciko',
        ]);
        $otherVaccine = VaccinationRecord::factory()->create([
            'pet_id' => $otherPet->id,
            'vaccine_name' => 'DHPPiL Shadow',
        ]);

        $this->authAs($ownerUser)
            ->getJson('/api/v1/portal/vaccinations')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.vaccine_name', 'Rabies Ciko');

        $this->authAs($ownerUser)
            ->getJson("/api/v1/portal/vaccinations/{$myVaccine->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $myVaccine->id);

        $this->authAs($ownerUser)
            ->getJson("/api/v1/portal/vaccinations/{$otherVaccine->id}")
            ->assertStatus(403);

        $this->authAs($ownerUser)
            ->getJson('/api/v1/vaccinations')
            ->assertStatus(403);
    }

    public function test_relational_conflict_409_prevents_deleting_pet_or_doctor_with_vaccinations(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();

        $customerUser = User::factory()->customer()->create();
        $owner = Owner::factory()->create(['user_id' => $customerUser->id]);
        $pet = Pet::factory()->create(['owner_id' => $owner->id]);

        VaccinationRecord::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
        ]);

        $this->authAs($admin)->deleteJson("/api/v1/pets/{$pet->id}")->assertStatus(409);
        $this->authAs($customerUser)->deleteJson("/api/v1/portal/pets/{$pet->id}")->assertStatus(409);
        $this->authAs($admin)->deleteJson("/api/v1/users/{$doctor->id}")->assertStatus(409);
    }
}
