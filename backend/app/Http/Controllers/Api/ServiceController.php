<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = Service::query();

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('category', 'like', "%{$escaped}%");
            });
        }

        if (is_string($request->query('category')) && $request->query('category') !== '') {
            $query->where('category', $request->query('category'));
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return ServiceResource::collection($query->orderBy('name')->paginate($perPage));
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        $service = Service::create($request->validated())->refresh();

        return response()->json([
            'message' => 'Data layanan berhasil ditambahkan.',
            'data' => new ServiceResource($service),
        ], 201);
    }

    public function show(Service $service): JsonResponse
    {
        return response()->json([
            'data' => new ServiceResource($service),
        ]);
    }

    public function update(UpdateServiceRequest $request, Service $service): JsonResponse
    {
        $data = $request->validated();

        $updatedService = DB::transaction(function () use ($service, $data): Service {
            $lockedService = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            $lockedService->update($data);

            return $lockedService->fresh();
        }, 3);

        return response()->json([
            'message' => 'Data layanan berhasil diperbarui.',
            'data' => new ServiceResource($updatedService),
        ]);
    }

    public function destroy(Service $service): JsonResponse
    {
        $deleted = DB::transaction(function () use ($service) {
            $lockedService = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();

            if ($lockedService->bookings()->exists()) {
                return false;
            }

            $lockedService->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'Layanan tidak dapat dihapus karena sudah digunakan pada data booking. Nonaktifkan layanan sebagai gantinya.',
            ], 409);
        }

        return response()->json([
            'message' => 'Data layanan berhasil dihapus.',
        ]);
    }
}
