<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Booking;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class UserController extends Controller
{
    public function doctors(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = User::query()
            ->where('role', 'doctor')
            ->with(['schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time')]);

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        } else {
            $query->where('is_active', true);
        }

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('specialization', 'like', "%{$escaped}%");
            });
        }

        return UserResource::collection($query->orderBy('name')->paginate($perPage));
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = User::query()->whereIn('role', ['admin', 'doctor']);

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('specialization', 'like', "%{$escaped}%");
            });
        }

        if (is_string($request->query('role')) && $request->query('role') !== '') {
            $query->where('role', $request->query('role'));
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return UserResource::collection($query->latest('id')->paginate($perPage));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->ensureNotDemoAccount(
            $request,
            'Akun demo tidak diizinkan menambahkan akun admin atau staf baru.'
        );

        try {
            $user = User::create($request->validated())->refresh();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => ['Email tersebut sudah digunakan oleh akun lain.'],
            ]);
        }

        return response()->json([
            'message' => 'Data staf berhasil ditambahkan.',
            'data' => new UserResource($user),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        $this->ensureStaffUser($user);

        return response()->json([
            'data' => new UserResource($user),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $this->ensureNotDemoAccount(
            $request,
            'Akun demo tidak diizinkan mengubah atau menonaktifkan akun admin atau staf.'
        );
        $this->ensureStaffUser($user);

        $data = $request->validated();

        if ($user->id === $request->user()->id) {
            if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                return response()->json([
                    'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
                ], 422);
            }

            if (isset($data['role']) && $data['role'] !== $user->role) {
                return response()->json([
                    'message' => 'Anda tidak dapat mengubah peran akun Anda sendiri.',
                ], 422);
            }
        }

        $passwordChanged = ! empty($data['password']);
        if (! $passwordChanged) {
            unset($data['password']);
        }

        $currentActor = $request->user();

        try {
            $updatedUser = DB::transaction(function () use ($user, $data, $passwordChanged, $currentActor): ?User {
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                if (
                    isset($data['role'])
                    && $lockedUser->role === 'doctor'
                    && $data['role'] !== 'doctor'
                    && (
                        $lockedUser->bookings()->whereIn('status', ['pending', 'confirmed', 'in_progress'])->exists()
                        || $lockedUser->conversations()->where('status', 'open')->exists()
                    )
                ) {
                    return null;
                }

                $emailChanged = isset($data['email'])
                    && strtolower((string) $data['email']) !== strtolower((string) $lockedUser->email);
                $roleChanged = isset($data['role']) && $data['role'] !== $lockedUser->role;

                $lockedUser->update($data);

                if ($emailChanged && $lockedUser->email_verified_at !== null) {
                    $lockedUser->forceFill(['email_verified_at' => null])->save();
                }

                if (! $lockedUser->is_active || $roleChanged) {
                    $lockedUser->tokens()->delete();
                } elseif ($passwordChanged || $emailChanged) {
                    $currentToken = $lockedUser->id === $currentActor->id
                        ? $currentActor->currentAccessToken()
                        : null;
                    $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->id : null;

                    $lockedUser->tokens()
                        ->when($currentTokenId, fn ($q) => $q->where('id', '!=', $currentTokenId))
                        ->delete();
                }

                return $lockedUser->fresh();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => ['Email tersebut sudah digunakan oleh akun lain.'],
            ]);
        }

        if ($updatedUser === null) {
            return response()->json([
                'message' => 'Peran dokter tidak dapat diubah karena masih memiliki booking aktif atau percakapan terbuka.',
            ], 409);
        }

        return response()->json([
            'message' => 'Data staf berhasil diperbarui.',
            'data' => new UserResource($updatedUser),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->ensureNotDemoAccount(
            $request,
            'Akun demo tidak diizinkan menghapus akun admin atau staf lain.'
        );
        $this->ensureStaffUser($user);

        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ], 422);
        }

        $deleted = DB::transaction(function () use ($user) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (
                $lockedUser->bookings()->exists()
                || $lockedUser->medicalRecords()->exists()
                || $lockedUser->vaccinationRecords()->exists()
                || $lockedUser->conversations()->exists()
                || Booking::where('created_by', $lockedUser->id)->exists()
                || Message::where('sender_type', 'staff')->where('sender_id', $lockedUser->id)->exists()
            ) {
                return false;
            }

            $lockedUser->tokens()->delete();
            $lockedUser->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'Staf tidak dapat dihapus karena masih memiliki riwayat booking, rekam medis, atau percakapan. Nonaktifkan akun sebagai gantinya.',
            ], 409);
        }

        return response()->json([
            'message' => 'Data staf berhasil dihapus.',
        ]);
    }

    private function ensureStaffUser(User $user): void
    {
        abort_unless(in_array($user->role, ['admin', 'doctor'], true), 404, 'Data staf tidak ditemukan.');
    }

    private function ensureNotDemoAccount(Request $request, string $message): void
    {
        if ($request->user()?->isDemoAccount()) {
            abort(403, $message);
        }
    }
}
