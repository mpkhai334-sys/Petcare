<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\RunAiTriageRequest;
use App\Http\Requests\Ai\UpdateAiTriageDecisionRequest;
use App\Http\Resources\AiTriageLogResource;
use App\Models\AiTriageLog;
use App\Models\Owner;
use App\Models\Pet;
use App\Services\Ai\PetCareAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class PortalAiController extends Controller
{
    public function __construct(
        private readonly PetCareAiService $aiService,
    ) {}

    private function resolveOwner(Request $request): Owner
    {
        $owner = $request->user()->ownerProfile;
        abort_if($owner === null, 404, 'Profil pemilik hewan tidak ditemukan.');

        return $owner;
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $owner = $this->resolveOwner($request);
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);

        $logs = AiTriageLog::query()
            ->where('owner_id', $owner->id)
            ->with([
                'pet:id,name,species,breed',
                'recommendedService:id,name,category,price,duration_minutes',
                'recommendedDoctor:id,name,specialization',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return AiTriageLogResource::collection($logs);
    }

    public function store(RunAiTriageRequest $request): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        $validated = $request->validated();

        $pet = null;
        if (! empty($validated['pet_id'])) {
            $pet = Pet::query()
                ->whereKey((int) $validated['pet_id'])
                ->where('owner_id', $owner->id)
                ->first();

            if ($pet === null) {
                throw ValidationException::withMessages([
                    'pet_id' => ['Hewan yang dipilih tidak ditemukan pada akun Anda.'],
                ]);
            }
        }

        $log = $this->aiService->runTriage(
            owner: $owner,
            pet: $pet,
            symptoms: $validated['symptoms'],
            durationDays: isset($validated['duration_days']) ? (int) $validated['duration_days'] : null,
        );

        return response()->json([
            'message' => 'Analisis triase awal berhasil dihasilkan.',
            'data' => new AiTriageLogResource($log),
        ], 201);
    }

    public function updateDecision(UpdateAiTriageDecisionRequest $request, AiTriageLog $aiTriageLog): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        abort_if((int) $aiTriageLog->owner_id !== (int) $owner->id, 403, 'Anda tidak berhak mengubah riwayat triase ini.');

        $validated = $request->validated();
        $updated = $this->aiService->recordDecision(
            log: $aiTriageLog,
            decision: $validated['decision'],
            note: $validated['decision_note'] ?? null,
        );

        return response()->json([
            'message' => 'Keputusan verifikasi Anda berhasil dicatat.',
            'data' => new AiTriageLogResource($updated),
        ]);
    }

    public function destroy(Request $request, AiTriageLog $aiTriageLog): JsonResponse
    {
        $owner = $this->resolveOwner($request);
        abort_if((int) $aiTriageLog->owner_id !== (int) $owner->id, 403, 'Anda tidak berhak menghapus riwayat triase ini.');

        $aiTriageLog->delete();

        return response()->json([
            'message' => 'Riwayat analisis AI berhasil dihapus secara permanen.',
        ]);
    }
}
