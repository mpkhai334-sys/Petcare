<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreOwnerRequest;
use App\Http\Requests\Owner\UpdateOwnerRequest;
use App\Http\Resources\OwnerResource;
use App\Http\Resources\PetResource;
use App\Models\Owner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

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
            'data'    => new OwnerResource($owner),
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
        $owner->update($request->validated());

        return response()->json([
            'message' => 'Data pemilik berhasil diperbarui.',
            'data'    => new OwnerResource($owner->fresh()),
        ]);
    }

    public function destroy(Owner $owner): JsonResponse
    {
        $deleted = DB::transaction(function () use ($owner) {
            $lockedOwner = Owner::whereKey($owner->id)->lockForUpdate()->firstOrFail();

            if ($lockedOwner->pets()->exists() || $lockedOwner->bookings()->exists() || $lockedOwner->conversations()->exists()) {
                return false;
            }

            $lockedOwner->delete();

            return true;
        });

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
