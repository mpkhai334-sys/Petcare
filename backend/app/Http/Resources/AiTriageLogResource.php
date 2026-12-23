<?php

namespace App\Http\Resources;

use App\Models\AiTriageLog;
use App\Services\Ai\PetCareAiService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AiTriageLog
 */
class AiTriageLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pet_id' => $this->pet_id,
            'pet' => $this->whenLoaded('pet', fn () => $this->pet ? [
                'id' => $this->pet->id,
                'name' => $this->pet->name,
                'species' => $this->pet->species,
                'breed' => $this->pet->breed,
            ] : null),
            'symptoms' => $this->symptoms,
            'duration_days' => $this->duration_days,
            'engine' => $this->engine,
            'model_name' => $this->model_name,
            'fallback_reason' => $this->fallback_reason,
            'urgency_level' => $this->urgency_level,
            'summary' => $this->summary,
            'care_tips' => $this->care_tips ?? [],
            'recommended_service' => $this->whenLoaded('recommendedService', fn () => $this->recommendedService ? [
                'id' => $this->recommendedService->id,
                'name' => $this->recommendedService->name,
                'category' => $this->recommendedService->category,
                'price' => (float) $this->recommendedService->price,
                'duration_minutes' => (int) $this->recommendedService->duration_minutes,
            ] : null),
            'recommended_doctor' => $this->whenLoaded('recommendedDoctor', fn () => $this->recommendedDoctor ? [
                'id' => $this->recommendedDoctor->id,
                'name' => $this->recommendedDoctor->name,
                'specialization' => $this->recommendedDoctor->specialization,
            ] : null),
            'recommendation_reason' => $this->recommendation_reason,
            'sources_used' => $this->sources_used ?? [],
            'vaccine_alert' => $this->vaccine_alert,
            'user_decision' => $this->user_decision,
            'decision_note' => $this->decision_note,
            'decided_at' => $this->decided_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'disclaimer' => PetCareAiService::TRIAGE_DISCLAIMER,
            'ethics_notice' => PetCareAiService::TRIAGE_ETHICS_NOTICE,
        ];
    }
}
