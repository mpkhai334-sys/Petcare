<?php

namespace Tests\Feature\MasterData;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_unauthenticated_user_cannot_access_services(): void
    {
        $this->getJson('/api/v1/services')->assertStatus(401);
    }

    public function test_doctor_can_list_filter_and_view_service_but_cannot_mutate(): void
    {
        $doctor = User::factory()->doctor()->create();
        $activeService = Service::factory()->create([
            'name'      => 'Vaksinasi Rabies',
            'category'  => 'Preventif',
            'is_active' => true,
        ]);
        Service::factory()->inactive()->create([
            'name'     => 'Layanan Nonaktif',
            'category' => 'Bedah',
        ]);

        $this->authAs($doctor)->getJson('/api/v1/services?search=Vaksin&category=Preventif&is_active=1')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson([
                'data' => [
                    ['id' => $activeService->id, 'name' => 'Vaksinasi Rabies'],
                ],
            ]);

        $this->authAs($doctor)->getJson("/api/v1/services/{$activeService->id}")
            ->assertStatus(200)
            ->assertJson(['data' => ['id' => $activeService->id]]);

        $this->authAs($doctor)->postJson('/api/v1/services', [
            'name'             => 'Grooming Medis',
            'category'         => 'Umum',
            'price'            => 120000,
            'duration_minutes' => 45,
        ])->assertStatus(403);

        $this->authAs($doctor)->patchJson("/api/v1/services/{$activeService->id}", [
            'price' => 200000,
        ])->assertStatus(403);

        $this->authAs($doctor)->deleteJson("/api/v1/services/{$activeService->id}")
            ->assertStatus(403);
    }

    public function test_admin_can_create_update_and_deactivate_service(): void
    {
        $admin = User::factory()->admin()->create();

        $createResponse = $this->authAs($admin)->postJson('/api/v1/services', [
            'name'             => 'Sterilisasi Kucing',
            'category'         => 'Bedah',
            'price'            => 750000,
            'duration_minutes' => 90,
        ]);

        $createResponse->assertStatus(201)
            ->assertJson([
                'message' => 'Data layanan berhasil ditambahkan.',
                'data'    => [
                    'name'             => 'Sterilisasi Kucing',
                    'price'            => 750000.0,
                    'duration_minutes' => 90,
                    'is_active'        => true,
                ],
            ]);

        $serviceId = $createResponse->json('data.id');

        $this->authAs($admin)->patchJson("/api/v1/services/{$serviceId}", [
            'price'     => 800000,
            'is_active' => false,
        ])
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'price'     => 800000.0,
                    'is_active' => false,
                ],
            ]);
    }

    public function test_service_validation_rejects_invalid_values(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)->postJson('/api/v1/services', [
            'name'             => '',
            'category'         => '',
            'price'            => -100,
            'duration_minutes' => 2,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'category', 'price', 'duration_minutes']);
    }

    public function test_admin_can_delete_unused_service_and_gets_409_when_used_by_booking(): void
    {
        $admin = User::factory()->admin()->create();
        $unusedService = Service::factory()->create();
        $usedService = Service::factory()->create();
        Booking::factory()->create(['service_id' => $usedService->id]);

        $this->authAs($admin)->deleteJson("/api/v1/services/{$unusedService->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('services', ['id' => $unusedService->id]);

        $this->authAs($admin)->deleteJson("/api/v1/services/{$usedService->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('services', ['id' => $usedService->id]);
    }
}
