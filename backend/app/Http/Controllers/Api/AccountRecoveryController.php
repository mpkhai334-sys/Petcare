<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Services\AccountSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountRecoveryController extends Controller
{
    public function __construct(
        private readonly AccountSecurityService $accountSecurityService,
    ) {}

    /**
     * Send or resend verification link to the authenticated user's email.
     */
    public function sendVerificationNotification(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isDemoAccount()) {
            return response()->json([
                'message' => 'Akun demo tidak memerlukan verifikasi email.',
            ], 403);
        }

        $sent = $this->accountSecurityService->sendVerificationEmail($user);

        if (! $sent) {
            return response()->json([
                'message' => 'Alamat email Anda sudah terverifikasi.',
                'already_verified' => true,
            ]);
        }

        return response()->json([
            'message' => 'Tautan verifikasi telah dikirim ke email Anda. Periksa kotak masuk atau folder spam.',
            'already_verified' => false,
        ]);
    }

    /**
     * Verify a user's email from the signed frontend link payload.
     */
    public function verifyEmail(VerifyEmailRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->accountSecurityService->verifyEmail(
            userId: (int) $validated['id'],
            hash: (string) $validated['hash'],
            expires: (int) $validated['expires'],
            signature: (string) $validated['signature'],
        );

        return response()->json([
            'message' => $result['already_verified']
                ? 'Alamat email Anda sudah terverifikasi sebelumnya.'
                : 'Email berhasil diverifikasi! Fitur pemulihan kata sandi kini aktif untuk akun Anda.',
            'already_verified' => $result['already_verified'],
            'user' => new UserResource($result['user']),
        ]);
    }

    /**
     * Send password reset link to verified active non-demo accounts.
     * Always responds generically to prevent email enumeration.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->accountSecurityService->sendPasswordResetLink((string) $request->validated('email'));

        return response()->json([
            'message' => 'Jika alamat email terdaftar dan sudah terverifikasi, tautan reset kata sandi telah dikirim ke kotak masuk Anda.',
        ]);
    }

    /**
     * Complete password reset using token from email.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $this->accountSecurityService->resetPassword(
            email: (string) $validated['email'],
            plainToken: (string) $validated['token'],
            newPassword: (string) $validated['password'],
        );

        return response()->json([
            'message' => 'Kata sandi berhasil diatur ulang. Silakan masuk menggunakan kata sandi baru Anda.',
        ]);
    }
}
