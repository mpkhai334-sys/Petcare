<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ai\DashboardAiInsightRequest;
use App\Services\Ai\PetCareAiService;
use Illuminate\Http\JsonResponse;

class DashboardAiController extends Controller
{
    public function __construct(
        private readonly PetCareAiService $aiService,
    ) {}

    public function insight(DashboardAiInsightRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $insight = $this->aiService->getClinicInsight(
            actor: $request->user(),
            date: $validated['date'] ?? null,
            dateFrom: $validated['date_from'] ?? null,
            dateTo: $validated['date_to'] ?? null,
            doctorId: isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
            forceRefresh: (bool) ($validated['refresh'] ?? false),
        );

        return response()->json([
            'data' => $insight,
        ]);
    }
}
