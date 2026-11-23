<?php

namespace Tests\Feature\MasterData;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_unauthenticated_user_cannot_access_rooms(): void
    {
        $this->getJson('/api/v1/rooms')->assertStatus(401);
    }

    public function test_doctor_can_list_filter_and_view_room_but_cannot_mutate(): void
    {
        $doctor = User::factory()->doctor()->create();
        $surgicalRoom = Room::factory()->create([
            'name'      => 'Surgical Room 1',
            'type'      => 'Bedah',
            'is_active' => true,
        ]);
        Room::factory()->inactive()->create([
            'name' => 'Old Exam Room',
            'type' => 'Umum',
        ]);

        $this->authAs($doctor)->getJson('/api/v1/rooms?search=Surgical&type=Bedah&is_active=1')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson([
                'data' => [
                    ['id' => $surgicalRoom->id, 'name' => 'Surgical Room 1'],
                ],
            ]);

        $this->authAs($doctor)->getJson("/api/v1/rooms/{$surgicalRoom->id}")
            ->assertStatus(200)
            ->assertJson(['data' => ['id' => $surgicalRoom->id]]);

        $this->authAs($doctor)->postJson('/api/v1/rooms', [
            'name' => 'ICU Room',
            'type' => 'Intensif',
        ])->assertStatus(403);

        $this->authAs($doctor)->patchJson("/api/v1/rooms/{$surgicalRoom->id}", [
            'name' => 'Edited',
        ])->assertStatus(403);

        $this->authAs($doctor)->deleteJson("/api/v1/rooms/{$surgicalRoom->id}")
            ->assertStatus(403);
    }

    public function test_admin_can_create_and_update_room(): void
    {
        $admin = User::factory()->admin()->create();

        $createResponse = $this->authAs($admin)->postJson('/api/v1/rooms', [
            'name' => 'Dental Suite',
            'type' => 'Dental',
        ]);

        $createResponse->assertStatus(201)
            ->assertJson([
                'message' => 'Data ruangan berhasil ditambahkan.',
                'data'    => [
                    'name'      => 'Dental Suite',
                    'type'      => 'Dental',
                    'is_active' => true,
                ],
            ]);

        $roomId = $createResponse->json('data.id');

        $this->authAs($admin)->patchJson("/api/v1/rooms/{$roomId}", [
            'is_active' => false,
        ])
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'is_active' => false,
                ],
            ]);
    }

    public function test_room_validation_errors(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)->postJson('/api/v1/rooms', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'type']);
    }

    public function test_admin_can_delete_unused_room_and_gets_409_when_has_reservations(): void
    {
        $admin = User::factory()->admin()->create();
        $unusedRoom = Room::factory()->create();
        $reservedRoom = Room::factory()->create();
        Reservation::factory()->create(['room_id' => $reservedRoom->id]);

        $this->authAs($admin)->deleteJson("/api/v1/rooms/{$unusedRoom->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('rooms', ['id' => $unusedRoom->id]);

        $this->authAs($admin)->deleteJson("/api/v1/rooms/{$reservedRoom->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('rooms', ['id' => $reservedRoom->id]);
    }
}
