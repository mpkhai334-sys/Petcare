<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthEmailRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_sends_verification_email_while_allowing_immediate_login(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Rina Pemilik',
            'email' => 'rina.verify@example.com',
            'phone' => '081234567890',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('user.is_email_verified', false)
            ->assertJsonPath('user.email_verified_at', null);

        Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $mail): bool {
            return $mail->hasTo('rina.verify@example.com')
                && str_contains($mail->verificationUrl, '/verify-email?');
        });
    }

    public function test_user_can_verify_email_via_signed_link_and_tampered_or_expired_links_fail(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->customer()->create([
            'email' => 'verifyme@example.com',
        ]);
        $token = $user->createToken('web')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/email/verification-notification')
            ->assertStatus(200);

        $capturedUrl = null;
        Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $mail) use (&$capturedUrl): bool {
            $capturedUrl = $mail->verificationUrl;

            return $mail->hasTo('verifyme@example.com');
        });

        $this->assertNotNull($capturedUrl);
        parse_str((string) parse_url((string) $capturedUrl, PHP_URL_QUERY), $query);

        // Tampered signature rejected
        $this->postJson('/api/v1/auth/email/verify', [
            'id' => $query['id'],
            'hash' => $query['hash'],
            'expires' => $query['expires'],
            'signature' => str_repeat('a', 64),
        ])->assertStatus(422);
        $this->assertNull($user->fresh()->email_verified_at);

        // Expired link rejected
        $this->postJson('/api/v1/auth/email/verify', [
            'id' => $query['id'],
            'hash' => $query['hash'],
            'expires' => now()->subMinutes(5)->timestamp,
            'signature' => $query['signature'],
        ])->assertStatus(422);
        $this->assertNull($user->fresh()->email_verified_at);

        // Valid signed link verifies email
        $this->postJson('/api/v1/auth/email/verify', [
            'id' => $query['id'],
            'hash' => $query['hash'],
            'expires' => $query['expires'],
            'signature' => $query['signature'],
        ])
            ->assertStatus(200)
            ->assertJsonPath('already_verified', false);

        $this->assertNotNull($user->fresh()->email_verified_at);

        // Resending after already verified sends no new email
        Mail::fake();
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/email/verification-notification')
            ->assertStatus(200)
            ->assertJsonPath('already_verified', true);
        Mail::assertNothingSent();
    }

    public function test_demo_account_cannot_request_email_verification(): void
    {
        Mail::fake();

        $demo = User::factory()->unverified()->admin()->create([
            'email' => 'demo_admin@demo.id',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$demo->createToken('web')->plainTextToken)
            ->postJson('/api/v1/auth/email/verification-notification')
            ->assertStatus(403);

        Mail::assertNothingSent();
    }

    public function test_forgot_password_only_sends_email_to_verified_active_non_demo_users(): void
    {
        Mail::fake();

        $unverified = User::factory()->unverified()->customer()->create([
            'email' => 'unverified@example.com',
        ]);
        $inactiveVerified = User::factory()->inactive()->customer()->create([
            'email' => 'inactive@example.com',
            'email_verified_at' => now(),
        ]);
        $demoVerified = User::factory()->admin()->create([
            'email' => 'demo_admin@demo.id',
            'email_verified_at' => now(),
        ]);
        $verified = User::factory()->customer()->create([
            'email' => 'verified@example.com',
            'email_verified_at' => now(),
        ]);

        // Unverified, unknown, inactive, and demo accounts all get generic 200 with NO email sent
        foreach ([
            $unverified->email,
            'nonexistent@example.com',
            $inactiveVerified->email,
            $demoVerified->email,
        ] as $blockedEmail) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => $blockedEmail])
                ->assertStatus(200);
        }

        Mail::assertNothingSent();
        $this->assertSame(0, DB::table('password_reset_tokens')->count());

        // Verified active non-demo user receives reset email and hashed token row
        $this->postJson('/api/v1/auth/forgot-password', ['email' => '  VERIFIED@Example.com  '])
            ->assertStatus(200);

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail): bool {
            return $mail->hasTo('verified@example.com')
                && str_contains($mail->resetUrl, '/reset-password?');
        });
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'verified@example.com']);
    }

    public function test_verified_user_can_reset_password_revokes_old_tokens_and_cannot_reuse_link(): void
    {
        Mail::fake();

        $user = User::factory()->customer()->create([
            'email' => 'resetuser@example.com',
            'password' => Hash::make('OldPassword123!'),
            'email_verified_at' => now(),
        ]);
        $oldToken = $user->createToken('web')->plainTextToken;

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'resetuser@example.com',
        ])->assertStatus(200);

        $capturedResetUrl = null;
        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use (&$capturedResetUrl): bool {
            $capturedResetUrl = $mail->resetUrl;

            return $mail->hasTo('resetuser@example.com');
        });

        parse_str((string) parse_url((string) $capturedResetUrl, PHP_URL_QUERY), $query);

        // Wrong token fails with 422
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'resetuser@example.com',
            'token' => 'wrong-token-value',
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])->assertStatus(422);

        // Valid token resets password and revokes existing Sanctum tokens
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $query['email'],
            'token' => $query['token'],
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])->assertStatus(200);

        $this->assertTrue(Hash::check('NewPassword456!', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'resetuser@example.com']);

        // Old Sanctum token is revoked
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$oldToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // Reusing reset token fails with 422
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $query['email'],
            'token' => $query['token'],
            'password' => 'AnotherPass789!',
            'password_confirmation' => 'AnotherPass789!',
        ])->assertStatus(422);
    }

    public function test_expired_password_reset_token_is_rejected(): void
    {
        $user = User::factory()->customer()->create([
            'email' => 'expiredreset@example.com',
            'password' => Hash::make('KeepMe123!'),
            'email_verified_at' => now(),
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('expired-plain-token'),
            'created_at' => now()->subMinutes(65),
        ]);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email,
            'token' => 'expired-plain-token',
            'password' => 'NewPass1234!',
            'password_confirmation' => 'NewPass1234!',
        ])->assertStatus(422);

        $this->assertTrue(Hash::check('KeepMe123!', $user->fresh()->password));
    }

    public function test_updating_staff_email_clears_email_verified_at(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create([
            'email' => 'dokter.lama@petcare.id',
            'email_verified_at' => now(),
        ]);

        $this->withHeader('Authorization', 'Bearer '.$admin->createToken('web')->plainTextToken)
            ->patchJson("/api/v1/users/{$doctor->id}", [
                'email' => 'dokter.baru@petcare.id',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.is_email_verified', false);

        $this->assertNull($doctor->fresh()->email_verified_at);
    }

    public function test_forgot_password_endpoint_is_rate_limited(): void
    {
        Mail::fake();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', [
                'email' => 'ratelimit.reset@example.com',
            ])->assertStatus(200);
        }

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'ratelimit.reset@example.com',
        ])->assertStatus(429);
    }
}
