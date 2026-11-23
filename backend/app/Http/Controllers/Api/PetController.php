<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pet\StorePetRequest;
use App\Http\Requests\Pet\UpdatePetRequest;
use App\Http\Resources\PetResource;
use App\Models\Pet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PetController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = Pet::query()->with('owner');

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('breed', 'like', "%{$search}%")
                    ->orWhereHas('owner', function ($ownerQuery) use ($search) {
                        $ownerQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('owner_id') && is_numeric($request->query('owner_id'))) {
            $query->where('owner_id', $request->integer('owner_id'));
        }

        if (is_string($request->query('species')) && $request->query('species') !== '') {
            $query->where('species', $request->query('species'));
        }

        if (is_string($request->query('gender')) && $request->query('gender') !== '') {
            $query->where('gender', $request->query('gender'));
        }

        return PetResource::collection($query->latest('id')->paginate($perPage));
    }

    public function store(StorePetRequest $request): JsonResponse
    {
        $pet = Pet::create($request->validated())->refresh()->load('owner');

        return response()->json([
            'message' => 'Data hewan berhasil ditambahkan.',
            'data'    => new PetResource($pet),
        ], 201);
    }

    public function show(Pet $pet): JsonResponse
    {
        $pet->load('owner');

        return response()->json([
            'data' => new PetResource($pet),
        ]);
    }

    public function update(UpdatePetRequest $request, Pet $pet): JsonResponse
    {
        $pet->update($request->validated());

        return response()->json([
            'message' => 'Data hewan berhasil diperbarui.',
            'data'    => new PetResource($pet->fresh()->load('owner')),
        ]);
    }

    public function destroy(Pet $pet): JsonResponse
    {
        if ($pet->bookings()->exists() || $pet->medicalRecords()->exists()) {
            return response()->json([
                'message' => 'Hewan tidak dapat dihapus karena masih memiliki riwayat booking atau rekam medis.',
            ], 409);
        }

        $pet->delete();

        return response()->json([
            'message' => 'Data hewan berhasil dihapus.',
        ]);
    }
}
