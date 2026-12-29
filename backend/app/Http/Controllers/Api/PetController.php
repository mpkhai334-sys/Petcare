<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pet\StorePetRequest;
use App\Http\Requests\Pet\UpdatePetRequest;
use App\Http\Resources\PetResource;
use App\Models\Pet;
use App\Services\PetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PetController extends Controller
{
    public function __construct(
        private readonly PetService $petService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = Pet::query()->with('owner');

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('breed', 'like', "%{$escaped}%")
                    ->orWhereHas('owner', function ($ownerQuery) use ($escaped) {
                        $ownerQuery->where('name', 'like', "%{$escaped}%");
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
        $pet = $this->petService->create($request->validated(), $request->file('photo'))->load('owner');

        return response()->json([
            'message' => 'Data hewan berhasil ditambahkan.',
            'data' => new PetResource($pet),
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
        $updatedPet = $this->petService->updateForStaff($pet, $request->validated(), $request->file('photo'));

        if ($updatedPet === null) {
            return response()->json([
                'message' => 'Pemilik hewan tidak dapat diubah karena hewan sudah memiliki riwayat booking atau rekam medis.',
            ], 409);
        }

        $updatedPet->load('owner');

        return response()->json([
            'message' => 'Data hewan berhasil diperbarui.',
            'data' => new PetResource($updatedPet),
        ]);
    }

    public function destroy(Pet $pet): JsonResponse
    {
        $deleted = $this->petService->deleteForStaff($pet);

        if (! $deleted) {
            return response()->json([
                'message' => 'Hewan tidak dapat dihapus karena masih memiliki riwayat booking atau rekam medis.',
            ], 409);
        }

        return response()->json([
            'message' => 'Data hewan berhasil dihapus.',
        ]);
    }

    public function photo(Pet $pet): StreamedResponse|JsonResponse
    {
        return $this->petService->servePhoto($pet);
    }
}
