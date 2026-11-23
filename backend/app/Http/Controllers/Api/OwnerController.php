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

class OwnerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = Owner::query()->withCount('pets');

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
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
        if ($owner->pets()->exists() || $owner->bookings()->exists() || $owner->conversations()->exists()) {
            return response()->json([
                'message' => 'Pemilik tidak dapat dihapus karena masih memiliki data hewan, booking, atau percakapan terkait.',
            ], 409);
        }

        $owner->delete();

        return response()->json([
            'message' => 'Data pemilik berhasil dihapus.',
        ]);
    }
}
