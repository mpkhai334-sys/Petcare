<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreOwnerRequest;
use App\Http\Requests\Owner\UpdateOwnerRequest;
use App\Http\Resources\OwnerResource;
use App\Http\Resources\PetResource;
use App\Models\Booking;
use App\Models\Owner;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OwnerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = Owner::query()->withCount('pets');

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%");
            });
        }

        return OwnerResource::collection($query->latest('id')->paginate($perPage));
    }

    public function store(StoreOwnerRequest $request): JsonResponse
    {
        $owner = Owner::create($request->validated())->refresh();

        return response()->json([
            'message' => 'Data pemilik berhasil ditambahkan.',
            'data' => new OwnerResource($owner),
        ], 201);
    }

    public function show(Owner $owner): JsonResponse
    {
        $owner->load('pets')->loadCount('pets');

        return response()->json([
            'data' => new OwnerResource($owner),
        ]);
    }

    public function pets(Request $request, Owner $owner): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        return PetResource::collection($owner->pets()->latest('id')->paginate($perPage));
    }

    public function update(UpdateOwnerRequest $request, Owner $owner): JsonResponse
    {
        $data = $request->validated();
        $actor = $request->user();

        try {
            $updatedOwner = DB::transaction(function () use ($owner, $data, $actor): Owner {
                $lockedOwner = Owner::whereKey($owner->id)->lockForUpdate()->firstOrFail();

                if ($lockedOwner->user_id !== null) {
                    $linkedUser = User::whereKey($lockedOwner->user_id)->lockForUpdate()->first();

                    if ($linkedUser !== null && $linkedUser->role === 'customer') {
                        $userUpdates = [];

                        if (array_key_exists('name', $data)) {
                            $userUpdates['name'] = trim((string) $data['name']);
                        }

                        if (array_key_exists('email', $data)) {
                            $normalizedEmail = is_string($data['email']) ? strtolower(trim($data['email'])) : '';
                            if ($normalizedEmail === '') {
                                throw ValidationException::withMessages([
                                    'email' => ['Email tidak boleh dikosongkan untuk pemilik yang memiliki akun portal.'],
                                ]);
                            }

                            if ($normalizedEmail !== strtolower((string) $linkedUser->email)) {
                                if (! $actor->isAdmin()) {
                                    throw new AuthorizationException('Hanya admin yang dapat mengubah email login akun portal pelanggan.');
                                }

                                $emailTaken = User::where('email', $normalizedEmail)
                                    ->where('id', '!=', $linkedUser->id)
                                    ->exists();

                                if ($emailTaken) {
                                    throw ValidationException::withMessages([
                                        'email' => ['Email tersebut sudah digunakan oleh akun lain.'],
                                    ]);
                                }

                                $userUpdates['email'] = $normalizedEmail;
                                $data['email'] = $normalizedEmail;
                            }
                        }

                        $lockedOwner->update($data);

                        if (! empty($userUpdates)) {
                            $emailChanged = array_key_exists('email', $userUpdates);
                            $linkedUser->update($userUpdates);
                            if ($emailChanged) {
                                $linkedUser->tokens()->delete();
                            }
                        }

                        return $lockedOwner->fresh();
                    }
                }

                $lockedOwner->update($data);

                return $lockedOwner->fresh();
            }, 3);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => ['Email tersebut sudah digunakan oleh akun lain.'],
            ]);
        }

        return response()->json([
            'message' => 'Data pemilik berhasil diperbarui.',
            'data' => new OwnerResource($updatedOwner),
        ]);
    }

    public function destroy(Owner $owner): JsonResponse
    {
        $deleted = DB::transaction(function () use ($owner): bool {
            $lockedOwner = Owner::whereKey($owner->id)->lockForUpdate()->firstOrFail();

            if ($lockedOwner->pets()->exists() || $lockedOwner->bookings()->exists() || $lockedOwner->conversations()->exists()) {
                return false;
            }

            $linkedUser = $lockedOwner->user_id !== null
                ? User::whereKey($lockedOwner->user_id)->lockForUpdate()->first()
                : null;

            if ($linkedUser !== null && Booking::where('created_by', $linkedUser->id)->exists()) {
                return false;
            }

            $lockedOwner->delete();

            if ($linkedUser !== null && $linkedUser->role === 'customer') {
                $linkedUser->tokens()->delete();
                $linkedUser->delete();
            }

            return true;
        }, 3);

        if (! $deleted) {
            return response()->json([
                'message' => 'Pemilik tidak dapat dihapus karena masih memiliki data hewan, booking, atau percakapan terkait.',
            ], 409);
        }

        return response()->json([
            'message' => 'Data pemilik berhasil dihapus.',
        ]);
    }
}
