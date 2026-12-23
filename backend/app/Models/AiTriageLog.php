<?php

namespace App\Models;

use Database\Factories\AiTriageLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiTriageLog extends Model
{
    /** @use HasFactory<AiTriageLogFactory> */
    use HasFactory;

    public const URGENCY_LEVELS = [
        'low',
        'medium',
        'high',
        'emergency',
    ];

    public const DECISIONS = [
        'pending',
        'accepted_booking',
        'consulted_chat',
        'dismissed',
    ];

    protected $fillable = [
        'owner_id',
        'pet_id',
        'symptoms',
        'duration_days',
        'engine',
        'model_name',
        'fallback_reason',
        'urgency_level',
        'summary',
        'care_tips',
        'recommended_service_id',
        'recommended_doctor_id',
        'recommendation_reason',
        'sources_used',
        'vaccine_alert',
        'user_decision',
        'decision_note',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'pet_id' => 'integer',
            'duration_days' => 'integer',
            'recommended_service_id' => 'integer',
            'recommended_doctor_id' => 'integer',
            'care_tips' => 'array',
            'sources_used' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function recommendedService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'recommended_service_id');
    }

    public function recommendedDoctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_doctor_id');
    }
}
