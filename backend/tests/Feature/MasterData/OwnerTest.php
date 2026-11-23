<?php

namespace Tests\Feature\MasterData;

use App\Models\Conversation;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_unauthenticated_user_cannot_access_owners(): void
    {
        $this->getJson('/api/v1/owners')->assertStatus(401);
    }

    public function test_inactive_user_cannot_access_owners(): void
    {
        $doctor = User::factory()->doctor()->inactive()->create();

        $this->authAs($doctor)->getJson('/api/v1/owners')->assertStatus(403);
    }

    public function test_admin_and_doctor_can_list_and_search_owners(): void
    {
        $doctor = User::factory()->doctor()->create();

        $budi = Owner::factory()->create(['name' => 'Budi Raharjo', 'phone' => '081234567890']);
        Pet::factory()->count(2)->create(['owner_id' => $budi->id]);
        Owner::factory()->create(['name' => 'Citra Lestari', 'phone' => '082345678901']);

        $response = $this->authAs($doctor)->getJson('/api/v1/owners?search=Budi');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'phone', 'email', 'address', 'pets_count', 'created_at', 'updated_at'],
                ],
                'links',
                'meta',
            ])
            ->assertJson([
                'data' => [
                    [
                        'id'         => $budi->id,
                        'name'       => 'Budi Raharjo',
                        'pets_count' => 2,
                    ],
                ],
            ]);
    }

    public function test_admin_and_doctor_can_create_owner_with_normalized_email(): void
    {
        $doctor = User::factory()->doctor()->create();

        $response = $this->authAs($doctor)->postJson('/api/v1/owners', [
            'name'    => 'Dian Purnomo',
            'phone'   => '083456789012',
            'email'   => '  DIAN@Example.COM  ',
            'address' => 'Jl. Melati No. 10',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Data pemilik berhasil ditambahkan.',
                'data'    => [
                    'name'  => 'Dian Purnomo',
                    'email' => 'dian@example.com',
                ],
            ]);

        $this->assertDatabaseHas('owners', [
            'name'  => 'Dian Purnomo',
            'email' => 'dian@example.com',
        ]);
    }

    public function test_owner_validation_errors(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)->postJson('/api/v1/owners', [
            'email' => 'bukan-email',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'phone', 'email']);
    }

    public function test_can_show_owner_detail_and_pets_list(): void
    {
        $doctor = User::factory()->doctor()->create();
        $owner = Owner::factory()->create();
        $pet = Pet::factory()->create(['owner_id' => $owner->id, 'name' => 'Milo']);

        $this->authAs($doctor)->getJson("/api/v1/owners/{$owner->id}")
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id'         => $owner->id,
                    'pets_count' => 1,
                    'pets'       => [
                        ['id' => $pet->id, 'name' => 'Milo'],
                    ],
                ],
            ]);

        $this->authAs($doctor)->getJson("/api/v1/owners/{$owner->id}/pets")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson([
                'data' => [
                    ['id' => $pet->id, 'name' => 'Milo'],
                ],
            ]);
    }

    public function test_admin_and_doctor_can_update_owner(): void
    {
        $doctor = User::factory()->doctor()->create();
        $owner = Owner::factory()->create(['name' => 'Nama Lama', 'email' => 'old@example.com']);

        $this->authAs($doctor)->patchJson("/api/v1/owners/{$owner->id}", [
            'name'  => 'Nama Baru',
            'email' => '',
        ])
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'name'  => 'Nama Baru',
                    'email' => null,
                ],
            ]);
    }

    public function test_doctor_cannot_delete_owner(): void
    {
        $doctor = User::factory()->doctor()->create();
        $owner = Owner::factory()->create();

        $this->authAs($doctor)->deleteJson("/api/v1/owners/{$owner->id}")
            ->assertStatus(403);

        $this->assertDatabaseHas('owners', ['id' => $owner->id]);
    }

    public function test_admin_can_delete_unused_owner_and_is_blocked_when_owner_has_pets(): void
    {
        $admin = User::factory()->admin()->create();
        $unusedOwner = Owner::factory()->create();
        $ownerWithPet = Owner::factory()->create();
        Pet::factory()->create(['owner_id' => $ownerWithPet->id]);

        $this->authAs($admin)->deleteJson("/api/v1/owners/{$unusedOwner->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('owners', ['id' => $unusedOwner->id]);

        $this->authAs($admin)->deleteJson("/api/v1/owners/{$ownerWithPet->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('owners', ['id' => $ownerWithPet->id]);
    }

    public function test_owner_rejects_non_string_email_and_blocks_delete_when_has_conversation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)->postJson('/api/v1/owners', [
            'name'  => 'Test Pemilik',
            'phone' => '081234567890',
            'email' => ['invalid@example.com'],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $ownerWithConversation = Owner::factory()->create();
        Conversation::factory()->create(['owner_id' => $ownerWithConversation->id]);

        $this->authAs($admin)->deleteJson("/api/v1/owners/{$ownerWithConversation->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('owners', ['id' => $ownerWithConversation->id]);
    }
}
