<?php

namespace Tests\Feature\MasterData;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserStaffTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_unauthenticated_user_cannot_access_doctors_or_users(): void
    {
        $this->getJson('/api/v1/doctors')->assertStatus(401);
        $this->getJson('/api/v1/users')->assertStatus(401);
    }

    public function test_admin_and_doctor_can_list_active_doctors_and_filter(): void
    {
        $requester = User::factory()->doctor()->create([
            'name' => 'Dr. Rina',
            'specialization' => 'Umum',
        ]);
        $activeBedah = User::factory()->doctor('Bedah Hewan')->create([
            'name' => 'Dr. Andi Pratama',
        ]);
        $inactiveDoctor = User::factory()->doctor('Dermatologi Hewan')->inactive()->create([
            'name' => 'Dr. Nonaktif',
        ]);
        User::factory()->admin()->create(['name' => 'Admin Klinik']);

        // Default returns active doctors only
        $this->authAs($requester)->getJson('/api/v1/doctors?search=Bedah')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson([
                'data' => [
                    ['id' => $activeBedah->id, 'name' => 'Dr. Andi Pratama'],
                ],
            ]);

        // Explicit is_active=0 returns inactive doctors
        $this->authAs($requester)->getJson('/api/v1/doctors?is_active=0')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson([
                'data' => [
                    ['id' => $inactiveDoctor->id, 'is_active' => false],
                ],
            ]);
    }

    public function test_doctor_cannot_access_users_management_endpoints(): void
    {
        $doctor = User::factory()->doctor()->create();
        $target = User::factory()->doctor()->create();

        $this->authAs($doctor)->getJson('/api/v1/users')->assertStatus(403);
        $this->authAs($doctor)->getJson("/api/v1/users/{$target->id}")->assertStatus(403);
        $this->authAs($doctor)->postJson('/api/v1/users', [
            'name' => 'Staf Baru',
            'email' => 'staf@petcare.id',
            'password' => 'password123',
            'role' => 'doctor',
        ])->assertStatus(403);
        $this->authAs($doctor)->patchJson("/api/v1/users/{$target->id}", [
            'name' => 'Ubah Nama',
        ])->assertStatus(403);
        $this->authAs($doctor)->deleteJson("/api/v1/users/{$target->id}")->assertStatus(403);
    }

    public function test_admin_can_list_filter_show_and_create_staff(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Super Admin']);
        User::factory()->doctor('Gigi & Mulut Hewan')->create(['name' => 'Dr. Budi']);
        User::factory()->doctor()->inactive()->create(['name' => 'Dr. Cuti']);

        $this->authAs($admin)->getJson('/api/v1/users?role=doctor&is_active=1&search=Budi')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $createResponse = $this->authAs($admin)->postJson('/api/v1/users', [
            'name' => 'Dr. Citra',
            'email' => '  CITRA@PetCare.id  ',
            'password' => 'secret1234',
            'role' => 'doctor',
            'specialization' => 'Dermatologi Hewan',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonMissingPath('data.password')
            ->assertJson([
                'message' => 'Data staf berhasil ditambahkan.',
                'data' => [
                    'name' => 'Dr. Citra',
                    'email' => 'citra@petcare.id',
                    'role' => 'doctor',
                    'specialization' => 'Dermatologi Hewan',
                    'is_active' => true,
                ],
            ]);

        $created = User::where('email', 'citra@petcare.id')->firstOrFail();
        $this->assertTrue(Hash::check('secret1234', $created->password));

        $this->authAs($admin)->getJson("/api/v1/users/{$created->id}")
            ->assertStatus(200)
            ->assertJson(['data' => ['id' => $created->id, 'email' => 'citra@petcare.id']]);
    }

    public function test_user_validation_rejects_duplicate_email_and_invalid_fields(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'existing@petcare.id']);

        $this->authAs($admin)->postJson('/api/v1/users', [
            'name' => '',
            'email' => 'EXISTING@petcare.id',
            'password' => '123',
            'role' => 'customer',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password', 'role']);
    }

    public function test_admin_can_update_staff_with_optional_password_and_deactivate_revokes_tokens(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->doctor()->create([
            'password' => Hash::make('old-password'),
            'is_active' => true,
        ]);
        $staffToken = $staff->createToken('web')->plainTextToken;

        // Update without password keeps old password intact
        $this->authAs($admin)->patchJson("/api/v1/users/{$staff->id}", [
            'name' => 'Dr. Updated',
        ])
            ->assertStatus(200)
            ->assertJson(['data' => ['name' => 'Dr. Updated']]);

        $this->assertTrue(Hash::check('old-password', $staff->fresh()->password));

        // Update with password changes password and deactivating revokes existing tokens
        $this->authAs($admin)->patchJson("/api/v1/users/{$staff->id}", [
            'password' => 'new-password123',
            'is_active' => false,
        ])
            ->assertStatus(200)
            ->assertJson(['data' => ['is_active' => false]]);

        $this->assertTrue(Hash::check('new-password123', $staff->fresh()->password));
        $this->assertSame(0, $staff->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$staffToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_admin_cannot_deactivate_demote_or_delete_self(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)->patchJson("/api/v1/users/{$admin->id}", [
            'is_active' => false,
        ])->assertStatus(422);

        $this->authAs($admin)->patchJson("/api/v1/users/{$admin->id}", [
            'role' => 'doctor',
        ])->assertStatus(422);

        $this->authAs($admin)->deleteJson("/api/v1/users/{$admin->id}")
            ->assertStatus(422);
    }

    public function test_admin_can_delete_unused_staff_and_gets_409_when_referenced_in_bookings(): void
    {
        $admin = User::factory()->admin()->create();
        $unusedDoctor = User::factory()->doctor()->create();
        $doctorWithBooking = User::factory()->doctor()->create();
        $creatorAdmin = User::factory()->admin()->create();

        Booking::factory()->create([
            'doctor_id' => $doctorWithBooking->id,
            'created_by' => $creatorAdmin->id,
        ]);

        $this->authAs($admin)->deleteJson("/api/v1/users/{$unusedDoctor->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $unusedDoctor->id]);

        $this->authAs($admin)->deleteJson("/api/v1/users/{$doctorWithBooking->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('users', ['id' => $doctorWithBooking->id]);

        $this->authAs($admin)->deleteJson("/api/v1/users/{$creatorAdmin->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('users', ['id' => $creatorAdmin->id]);
    }

    public function test_user_validation_rejects_non_string_email_payload_with_422(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)->postJson('/api/v1/users', [
            'name' => 'Staf Baru',
            'email' => ['staf@petcare.id'],
            'password' => 'secret1234',
            'role' => 'doctor',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_demo_admin_and_demo_doctor_cannot_create_update_or_delete_admin_or_staff(): void
    {
        $realAdmin = User::factory()->admin()->create(['email' => 'admin@petcare.id']);
        $realDoctor = User::factory()->doctor()->create(['email' => 'andi@petcare.id']);
        $demoAdmin = User::factory()->admin()->create(['email' => 'demo_admin@demo.id']);
        $demoDoctor = User::factory()->doctor()->create(['email' => 'demo_dokter@demo.id']);

        // Demo admin CAN still read staff directory and details
        $this->authAs($demoAdmin)->getJson('/api/v1/users')
            ->assertStatus(200);
        $this->authAs($demoAdmin)->getJson("/api/v1/users/{$realDoctor->id}")
            ->assertStatus(200);
        $this->authAs($demoAdmin)->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.is_demo', true);

        // Demo admin CANNOT delete, update, deactivate, or create any admin/staff account
        $this->authAs($demoAdmin)->deleteJson("/api/v1/users/{$realAdmin->id}")
            ->assertStatus(403);
        $this->authAs($demoAdmin)->deleteJson("/api/v1/users/{$realDoctor->id}")
            ->assertStatus(403);
        $this->authAs($demoAdmin)->patchJson("/api/v1/users/{$realAdmin->id}", [
            'is_active' => false,
            'name' => 'Hacked Admin',
        ])->assertStatus(403);
        $this->authAs($demoAdmin)->patchJson("/api/v1/users/{$demoAdmin->id}", [
            'name' => 'Ubah Demo Admin',
        ])->assertStatus(403);
        $this->authAs($demoAdmin)->postJson('/api/v1/users', [
            'name' => 'Rogue Admin',
            'email' => 'rogue@petcare.id',
            'password' => 'secret1234',
            'role' => 'admin',
        ])->assertStatus(403);

        // Demo doctor ALSO cannot delete, update, or create any admin/staff account
        $this->authAs($demoDoctor)->deleteJson("/api/v1/users/{$realAdmin->id}")
            ->assertStatus(403);
        $this->authAs($demoDoctor)->deleteJson("/api/v1/users/{$realDoctor->id}")
            ->assertStatus(403);
        $this->authAs($demoDoctor)->patchJson("/api/v1/users/{$realDoctor->id}", [
            'is_active' => false,
        ])->assertStatus(403);
        $this->authAs($demoDoctor)->postJson('/api/v1/users', [
            'name' => 'Rogue Staff',
            'email' => 'rogue2@petcare.id',
            'password' => 'secret1234',
            'role' => 'doctor',
        ])->assertStatus(403);

        // Real admin and real doctor remain intact and active
        $this->assertDatabaseHas('users', ['id' => $realAdmin->id, 'is_active' => true]);
        $this->assertDatabaseHas('users', ['id' => $realDoctor->id, 'is_active' => true]);
        $this->assertDatabaseMissing('users', ['email' => 'rogue@petcare.id']);

        // Regular non-demo admin retains full staff management authority
        $this->authAs($realAdmin)->deleteJson("/api/v1/users/{$realDoctor->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('users', ['id' => $realDoctor->id]);
    }
}
