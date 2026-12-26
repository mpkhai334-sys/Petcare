<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_with_valid_credentials(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@petcare.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@petcare.id',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'token',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'specialization',
                    'avatar',
                    'is_active',
                ],
            ])
            ->assertJson([
                'user' => [
                    'email' => 'admin@petcare.id',
                    'role' => 'admin',
                ],
            ]);
    }

    public function test_doctor_can_login_with_valid_credentials(): void
    {
        $doctor = User::factory()->create([
            'email' => 'doctor@petcare.id',
            'password' => Hash::make('password'),
            'role' => 'doctor',
            'specialization' => 'Bedah Hewan',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'doctor@petcare.id',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'user' => [
                    'email' => 'doctor@petcare.id',
                    'role' => 'doctor',
                    'specialization' => 'Bedah Hewan',
                ],
            ]);
    }

    public function test_user_cannot_login_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'admin@petcare.id',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@petcare.id',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@petcare.id',
            'password' => Hash::make('password'),
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@petcare.id',
            'password' => 'password',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
            ]);
    }

    public function test_login_validation_requires_email_and_password(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_protected_route_returns_401_when_unauthenticated(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_access_me_profile(): void
    {
        $user = User::factory()->create([
            'email' => 'doctor@petcare.id',
            'role' => 'doctor',
            'is_active' => true,
        ]);

        $token = $user->createToken('web')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'role' => 'doctor',
                ],
            ]);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'doctor@petcare.id',
            'role' => 'doctor',
            'is_active' => true,
        ]);

        $token = $user->createToken('web')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'Logout berhasil']);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Reset auth guard state for subsequent request in same test cycle
        $this->app['auth']->forgetGuards();

        $profileResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me');

        $profileResponse->assertStatus(401);
    }

    public function test_role_middleware_allows_user_with_permitted_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $token = $admin->createToken('web')->plainTextToken;

        Route::get('/api/v1/test-admin-only', fn () => response()->json(['message' => 'ok']))
            ->middleware(['auth:sanctum', 'role:admin']);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/test-admin-only');

        $response->assertStatus(200)
            ->assertJson(['message' => 'ok']);
    }

    public function test_role_middleware_blocks_user_with_forbidden_role(): void
    {
        $doctor = User::factory()->create(['role' => 'doctor', 'is_active' => true]);
        $token = $doctor->createToken('web')->plainTextToken;

        Route::get('/api/v1/test-admin-only', fn () => response()->json(['message' => 'ok']))
            ->middleware(['auth:sanctum', 'role:admin']);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/test-admin-only');

        $response->assertStatus(403)
            ->assertJson(['message' => 'Forbidden']);
    }

    public function test_user_can_login_with_case_insensitive_email(): void
    {
        User::factory()->create([
            'email' => 'andi@petcare.id',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => '  ANDI@PETCARE.ID  ',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'user' => [
                    'email' => 'andi@petcare.id',
                ],
            ]);
    }

    public function test_role_middleware_returns_401_if_request_has_no_authenticated_user(): void
    {
        Route::get('/api/v1/test-direct-role', fn () => response()->json(['message' => 'ok']))
            ->middleware('role:admin');

        $response = $this->getJson('/api/v1/test-direct-role');

        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_login_rejects_non_string_email_payload_with_422(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => ['admin@petcare.id'],
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_cannot_login_with_nonexistent_email(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'tidakada@petcare.id',
            'password' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_deactivated_user_with_existing_token_is_blocked_with_403(): void
    {
        $user = User::factory()->doctor()->create(['is_active' => true]);
        $token = $user->createToken('web')->plainTextToken;

        $user->update(['is_active' => false]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
            ]);
    }

    public function test_expired_token_is_rejected_with_401(): void
    {
        $user = User::factory()->admin()->create(['is_active' => true]);
        $newToken = $user->createToken('web');

        $newToken->accessToken->forceFill([
            'created_at' => now()->subDays(2),
        ])->save();

        $response = $this->withHeader('Authorization', 'Bearer '.$newToken->plainTextToken)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(401);
    }

    public function test_unauthenticated_request_without_json_accept_header_returns_json_401(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer 999|fake-token')
            ->get('/api/v1/auth/me');

        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_user_resource_hides_sensitive_fields_and_formats_avatar_urls(): void
    {
        $relativeUser = User::factory()->doctor()->create(['avatar' => 'avatars/doc.jpg']);
        $httpNamedUser = User::factory()->doctor()->create(['avatar' => 'http_avatar.jpg']);
        $externalUser = User::factory()->doctor()->create(['avatar' => 'https://cdn.example.com/avatar.png']);

        $res1 = $this->withHeader('Authorization', 'Bearer '.$relativeUser->createToken('web')->plainTextToken)
            ->getJson('/api/v1/auth/me');
        $res1->assertStatus(200)
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');
        $this->assertStringEndsWith('/storage/avatars/doc.jpg', $res1->json('user.avatar'));

        $this->app['auth']->forgetGuards();

        $res2 = $this->withHeader('Authorization', 'Bearer '.$httpNamedUser->createToken('web')->plainTextToken)
            ->getJson('/api/v1/auth/me');
        $res2->assertStatus(200);
        $this->assertStringEndsWith('/storage/http_avatar.jpg', $res2->json('user.avatar'));

        $this->app['auth']->forgetGuards();

        $res3 = $this->withHeader('Authorization', 'Bearer '.$externalUser->createToken('web')->plainTextToken)
            ->getJson('/api/v1/auth/me');
        $res3->assertStatus(200)
            ->assertJson([
                'user' => [
                    'avatar' => 'https://cdn.example.com/avatar.png',
                ],
            ]);
    }

    public function test_role_middleware_allows_multiple_permitted_roles(): void
    {
        Route::get('/api/v1/test-multi-role', fn () => response()->json(['message' => 'ok']))
            ->middleware(['auth:sanctum', 'active', 'role:admin,doctor']);

        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();

        $this->withHeader('Authorization', 'Bearer '.$admin->createToken('web')->plainTextToken)
            ->getJson('/api/v1/test-multi-role')
            ->assertStatus(200);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$doctor->createToken('web')->plainTextToken)
            ->getJson('/api/v1/test-multi-role')
            ->assertStatus(200);
    }

    public function test_login_rate_limiter_blocks_excessive_attempts_with_429(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'ratelimit@petcare.id',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratelimit@petcare.id',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_authenticated_users_can_change_password_and_other_device_tokens_are_revoked(): void
    {
        $user = User::factory()->create([
            'email' => 'changepw@petcare.id',
            'password' => Hash::make('OldPassword123!'),
            'role' => 'doctor',
            'is_active' => true,
        ]);

        $currentToken = $user->createToken('active-device')->plainTextToken;
        $otherDeviceToken = $user->createToken('other-device')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ])
            ->assertStatus(200)
            ->assertJson([
                'message' => 'Kata sandi berhasil diperbarui. Sesi di perangkat lain telah dikeluarkan.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword456!', $user->password));
        $this->assertFalse(Hash::check('OldPassword123!', $user->password));

        $this->app['auth']->forgetGuards();

        // Current device token remains valid
        $this->withHeader('Authorization', 'Bearer '.$currentToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200);

        $this->app['auth']->forgetGuards();

        // Other device token was revoked
        $this->withHeader('Authorization', 'Bearer '.$otherDeviceToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_change_password_rejects_wrong_current_password_and_same_password(): void
    {
        $user = User::factory()->create([
            'email' => 'wrongcurrent@petcare.id',
            'password' => Hash::make('CurrentPass123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $token = $user->createToken('web')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'WrongCurrent123!',
                'password' => 'BrandNewPass456!',
                'password_confirmation' => 'BrandNewPass456!',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password']);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'CurrentPass123!',
                'password' => 'CurrentPass123!',
                'password_confirmation' => 'CurrentPass123!',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->assertTrue(Hash::check('CurrentPass123!', $user->fresh()->password));
    }

    public function test_change_password_requires_active_authentication(): void
    {
        $this->putJson('/api/v1/auth/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])->assertStatus(401);

        $inactive = User::factory()->inactive()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $this->withHeader('Authorization', 'Bearer '.$inactive->createToken('web')->plainTextToken)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ])
            ->assertStatus(403)
            ->assertJson(['code' => 'ACCOUNT_DEACTIVATED']);
    }

    public function test_demo_accounts_cannot_change_password(): void
    {
        foreach ([
            ['email' => 'demo_admin@demo.id', 'role' => 'admin'],
            ['email' => 'demo_dokter@demo.id', 'role' => 'doctor'],
            ['email' => 'demo_customer@demo.id', 'role' => 'customer'],
        ] as $entry) {
            $user = User::factory()->create([
                'email' => $entry['email'],
                'role' => $entry['role'],
                'password' => Hash::make('Demopass123'),
                'is_active' => true,
            ]);

            $this->app['auth']->forgetGuards();
            $token = $user->createToken('web')->plainTextToken;

            $this->withHeader('Authorization', 'Bearer '.$token)
                ->putJson('/api/v1/auth/password', [
                    'current_password' => 'Demopass123',
                    'password' => 'HijackedPass999!',
                    'password_confirmation' => 'HijackedPass999!',
                ])
                ->assertStatus(403);

            $this->assertTrue(Hash::check('Demopass123', $user->fresh()->password));
        }
    }
}
