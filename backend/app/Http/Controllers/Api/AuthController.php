<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Owner;
use App\Models\User;
use App\Services\AccountSecurityService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly AccountSecurityService $accountSecurityService,
    ) {}

    /**
     * Register a new customer account and issue API token.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $user = DB::transaction(function () use ($validated): User {
                $createdUser = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => 'customer',
                    'specialization' => null,
                    'is_active' => true,
                ]);

                Owner::create([
                    'user_id' => $createdUser->id,
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'email' => $validated['email'],
                    'address' => $validated['address'] ?? null,
                ]);

                return $createdUser->load('ownerProfile');
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => ['Email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.'],
            ]);
        }

        $token = $user->createToken('web')->plainTextToken;

        try {
            $this->accountSecurityService->sendVerificationEmail($user);
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email verifikasi saat registrasi.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => 'Pendaftaran akun berhasil. Selamat datang di PetCare!',
            'token' => $token,
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * Handle user login and issue API token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::where('email', $credentials['email'])->first();

        // Dummy bcrypt hash to mitigate timing side-channel for non-existent emails
        $dummyHash = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $passwordValid = Hash::check($credentials['password'], $user?->password ?? $dummyHash);

        if (! $user || ! $passwordValid) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang diberikan tidak cocok dengan data kami.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'code' => 'ACCOUNT_DEACTIVATED',
                'message' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
            ], 403);
        }

        if ($user->isCustomer()) {
            $user->load('ownerProfile');
        }

        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Get authenticated user profile.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->isCustomer()) {
            $user->load('ownerProfile');
        }

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Change password for the authenticated user and revoke other device tokens.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isDemoAccount()) {
            return response()->json([
                'message' => 'Kata sandi akun demo tidak dapat diubah agar akun tetap dapat digunakan untuk pengujian.',
            ], 403);
        }

        $validated = $request->validated();

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Kata sandi saat ini tidak sesuai.'],
            ]);
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->password = $validated['password'];
            $user->save();

            $currentToken = $user->currentAccessToken();
            $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->id : null;

            $user->tokens()
                ->when($currentTokenId !== null, fn ($query) => $query->where('id', '!=', $currentTokenId))
                ->delete();
        });

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui. Sesi di perangkat lain telah dikeluarkan.',
        ]);
    }

    /**
     * Handle user logout and revoke current token.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Logout berhasil',
        ]);
    }
}
