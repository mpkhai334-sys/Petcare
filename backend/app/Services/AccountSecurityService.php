<?php

namespace App\Services;

use App\Mail\ResetPasswordMail;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AccountSecurityService
{
    public const VERIFICATION_TTL_MINUTES = 60;

    public const RESET_TTL_MINUTES = 60;

    /**
     * Send signed verification email to an unverified user.
     *
     * @return bool True if an email was dispatched, false if already verified.
     */
    public function sendVerificationEmail(User $user): bool
    {
        if ($user->hasVerifiedEmail()) {
            return false;
        }

        $expires = now()->addMinutes(self::VERIFICATION_TTL_MINUTES)->timestamp;
        $emailHash = sha1(strtolower(trim((string) $user->email)));
        $signature = $this->signVerificationPayload($user->id, $emailHash, $expires);

        $query = http_build_query([
            'id' => $user->id,
            'hash' => $emailHash,
            'expires' => $expires,
            'signature' => $signature,
        ]);

        $verificationUrl = $this->frontendBaseUrl().'/verify-email?'.$query;

        Mail::to($user->email)->send(new VerifyEmailMail(
            user: $user,
            verificationUrl: $verificationUrl,
            expiresInMinutes: self::VERIFICATION_TTL_MINUTES,
        ));

        return true;
    }

    /**
     * Validate HMAC-signed payload and mark user's email as verified.
     *
     * @return array{user: User, already_verified: bool}
     */
    public function verifyEmail(int $userId, string $hash, int $expires, string $signature): array
    {
        if ($expires < now()->timestamp) {
            throw ValidationException::withMessages([
                'expires' => ['Tautan verifikasi email sudah kedaluwarsa. Silakan kirim ulang email verifikasi.'],
            ]);
        }

        $expectedSignature = $this->signVerificationPayload($userId, $hash, $expires);
        if (! hash_equals($expectedSignature, strtolower($signature))) {
            throw ValidationException::withMessages([
                'signature' => ['Tautan verifikasi email tidak valid atau telah diubah.'],
            ]);
        }

        $user = User::query()->find($userId);

        if (! $user || ! $user->is_active) {
            throw ValidationException::withMessages([
                'id' => ['Tautan verifikasi email tidak valid.'],
            ]);
        }

        $expectedEmailHash = sha1(strtolower(trim((string) $user->email)));
        if (! hash_equals($expectedEmailHash, strtolower($hash))) {
            throw ValidationException::withMessages([
                'hash' => ['Tautan verifikasi tidak cocok dengan alamat email akun saat ini.'],
            ]);
        }

        if ($user->hasVerifiedEmail()) {
            return [
                'user' => $user,
                'already_verified' => true,
            ];
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        return [
            'user' => $user->fresh(),
            'already_verified' => false,
        ];
    }

    /**
     * Dispatch a password reset email ONLY when the account exists, is active,
     * is not a shared demo account, and has a verified email address.
     */
    public function sendPasswordResetLink(string $email): void
    {
        $normalizedEmail = strtolower(trim($email));
        $user = User::query()->where('email', $normalizedEmail)->first();

        if (! $user || ! $user->is_active || $user->isDemoAccount() || ! $user->hasVerifiedEmail()) {
            return;
        }

        $plainToken = Str::random(64);
        $hashedToken = Hash::make($plainToken);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $normalizedEmail],
            [
                'token' => $hashedToken,
                'created_at' => now(),
            ]
        );

        $query = http_build_query([
            'token' => $plainToken,
            'email' => $normalizedEmail,
        ]);

        $resetUrl = $this->frontendBaseUrl().'/reset-password?'.$query;

        Mail::to($user->email)->send(new ResetPasswordMail(
            user: $user,
            resetUrl: $resetUrl,
            expiresInMinutes: self::RESET_TTL_MINUTES,
        ));
    }

    /**
     * Verify password reset token, update password, revoke active tokens,
     * and consume the reset record atomically.
     */
    public function resetPassword(string $email, string $plainToken, string $newPassword): void
    {
        $normalizedEmail = strtolower(trim($email));

        DB::transaction(function () use ($normalizedEmail, $plainToken, $newPassword): void {
            $record = DB::table('password_reset_tokens')
                ->where('email', $normalizedEmail)
                ->lockForUpdate()
                ->first();

            if (! $record || empty($record->created_at)) {
                $this->throwInvalidResetToken();
            }

            $createdAt = Carbon::parse($record->created_at);
            if ($createdAt->addMinutes(self::RESET_TTL_MINUTES)->isPast()) {
                DB::table('password_reset_tokens')->where('email', $normalizedEmail)->delete();
                $this->throwInvalidResetToken();
            }

            if (! Hash::check($plainToken, (string) $record->token)) {
                $this->throwInvalidResetToken();
            }

            $user = User::query()
                ->where('email', $normalizedEmail)
                ->lockForUpdate()
                ->first();

            if (! $user || ! $user->is_active || $user->isDemoAccount() || ! $user->hasVerifiedEmail()) {
                $this->throwInvalidResetToken();
            }

            $user->password = $newPassword;
            $user->save();

            $user->tokens()->delete();
            DB::table('password_reset_tokens')->where('email', $normalizedEmail)->delete();
        });
    }

    private function signVerificationPayload(int $userId, string $emailHash, int $expires): string
    {
        $key = (string) config('app.key');

        return hash_hmac('sha256', "{$userId}|".strtolower($emailHash)."|{$expires}", $key);
    }

    private function frontendBaseUrl(): string
    {
        return rtrim((string) config('app.frontend_url', config('app.url', 'http://localhost:5173')), '/');
    }

    private function throwInvalidResetToken(): never
    {
        throw ValidationException::withMessages([
            'token' => ['Tautan reset kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.'],
        ]);
    }
}
