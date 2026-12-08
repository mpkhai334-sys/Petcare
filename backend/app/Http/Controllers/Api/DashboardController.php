<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\DashboardScheduleRequest;
use App\Http\Requests\Dashboard\DashboardSummaryRequest;
use App\Http\Requests\Dashboard\TopTreatmentsRequest;
use App\Http\Requests\Dashboard\VisitsTrendRequest;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {
    }

    public function summary(DashboardSummaryRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = $this->dashboardService->getSummary(
            $request->user(),
            $validated['date'] ?? null,
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null,
            isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
        );

        return response()->json(['data' => $data]);
    }

    public function topTreatments(TopTreatmentsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = $this->dashboardService->getTopTreatments(
            $request->user(),
            $validated['date_from'] ?? null,
            $validated['date_to'] ?? null,
            (int) ($validated['limit'] ?? 5),
            (bool) ($validated['include_cancelled'] ?? false),
            isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
        );

        return response()->json(['data' => $data]);
    }

    public function schedule(DashboardScheduleRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = $this->dashboardService->getSchedule(
            $request->user(),
            $validated['date'] ?? null,
            isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
        );

        return response()->json(['data' => $data]);
    }

    public function visitsTrend(VisitsTrendRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $data = $this->dashboardService->getVisitsTrend(
            $request->user(),
            $validated['period'] ?? 'monthly',
            (int) ($validated['months'] ?? 6),
            (int) ($validated['days'] ?? 14),
            isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
        );

        return response()->json(['data' => $data]);
    }

    public function speciesDistribution(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'doctor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
        ], [
            'doctor_id.integer' => 'ID dokter tidak valid.',
            'doctor_id.exists'  => 'Data dokter tidak ditemukan.',
        ]);

        $data = $this->dashboardService->getSpeciesDistribution(
            $request->user(),
            isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
        );

        return response()->json(['data' => $data]);
    }
}
