<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Room\StoreRoomRequest;
use App\Http\Requests\Room\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = Room::query();

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $query->where(function ($q) use ($escaped) {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('type', 'like', "%{$escaped}%");
            });
        }

        if (is_string($request->query('type')) && $request->query('type') !== '') {
            $query->where('type', $request->query('type'));
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return RoomResource::collection($query->orderBy('name')->paginate($perPage));
    }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $room = Room::create($request->validated())->refresh();

        return response()->json([
            'message' => 'Data ruangan berhasil ditambahkan.',
            'data' => new RoomResource($room),
        ], 201);
    }

    public function show(Room $room): JsonResponse
    {
        return response()->json([
            'data' => new RoomResource($room),
        ]);
    }

    public function update(UpdateRoomRequest $request, Room $room): JsonResponse
    {
        $data = $request->validated();

        $updatedRoom = DB::transaction(function () use ($room, $data): ?Room {
            $lockedRoom = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();

            if (
                array_key_exists('is_active', $data)
                && ! $data['is_active']
                && $lockedRoom->reservations()->whereIn('status', ['reserved', 'in_use'])->exists()
            ) {
                return null;
            }

            $lockedRoom->update($data);

            return $lockedRoom->fresh();
        }, 3);

        if ($updatedRoom === null) {
            return response()->json([
                'message' => 'Ruangan tidak dapat dinonaktifkan karena masih memiliki reservasi aktif atau sedang digunakan.',
            ], 409);
        }

        return response()->json([
            'message' => 'Data ruangan berhasil diperbarui.',
            'data' => new RoomResource($updatedRoom),
        ]);
    }

    public function destroy(Room $room): JsonResponse
    {
        $deleted = DB::transaction(function () use ($room) {
            $lockedRoom = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();

            if ($lockedRoom->reservations()->exists()) {
                return false;
            }

            $lockedRoom->delete();

            return true;
        });

        if (! $deleted) {
            return response()->json([
                'message' => 'Ruangan tidak dapat dihapus karena sudah memiliki data reservasi. Nonaktifkan ruangan sebagai gantinya.',
            ], 409);
        }

        return response()->json([
            'message' => 'Data ruangan berhasil dihapus.',
        ]);
    }
}
