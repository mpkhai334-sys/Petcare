<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function doctors(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = User::query()->where('role', 'doctor');

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        } else {
            $query->where('is_active', true);
        }

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%");
            });
        }

        return UserResource::collection($query->orderBy('name')->paginate($perPage));
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = User::query();

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%");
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
        $user = User::create($request->validated())->refresh();

        return response()->json([
            'message' => 'Data staf berhasil ditambahkan.',
            'data'    => new UserResource($user),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'data' => new UserResource($user),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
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

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => 'Data staf berhasil diperbarui.',
            'data'    => new UserResource($user->fresh()),
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ], 422);
        }

        if (
            $user->bookings()->exists()
            || $user->medicalRecords()->exists()
            || $user->conversations()->exists()
            || Booking::where('created_by', $user->id)->exists()
        ) {
            return response()->json([
                'message' => 'Staf tidak dapat dihapus karena masih memiliki riwayat booking, rekam medis, atau percakapan. Nonaktifkan akun sebagai gantinya.',
            ], 409);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'Data staf berhasil dihapus.',
        ]);
    }
}
