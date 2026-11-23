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

class RoomController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $query = Room::query();

        if (is_string($request->query('search')) && ($search = trim($request->query('search'))) !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%");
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
            'data'    => new RoomResource($room),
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
        $room->update($request->validated());

        return response()->json([
            'message' => 'Data ruangan berhasil diperbarui.',
            'data'    => new RoomResource($room->fresh()),
        ]);
    }

    public function destroy(Room $room): JsonResponse
    {
        if ($room->reservations()->exists()) {
            return response()->json([
                'message' => 'Ruangan tidak dapat dihapus karena sudah memiliki data reservasi. Nonaktifkan ruangan sebagai gantinya.',
            ], 409);
        }

        $room->delete();

        return response()->json([
            'message' => 'Data ruangan berhasil dihapus.',
        ]);
    }
}
