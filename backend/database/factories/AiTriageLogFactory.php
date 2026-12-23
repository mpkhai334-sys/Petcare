<?php

namespace Database\Factories;

use App\Models\AiTriageLog;
use App\Models\Owner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiTriageLog>
 */
class AiTriageLogFactory extends Factory
{
    protected $model = AiTriageLog::class;

    public function definition(): array
    {
        return [
            'owner_id' => Owner::factory(),
            'pet_id' => null,
            'symptoms' => 'Kucing tampak lemas dan nafsu makan menurun sejak pagi.',
            'duration_days' => 1,
            'engine' => 'local_fallback',
            'model_name' => 'petcare-rule-v1',
            'fallback_reason' => 'api_key_not_configured',
            'urgency_level' => 'medium',
            'summary' => 'Keluhan menunjukkan indikasi awal yang perlu dipantau dan diperiksakan ke dokter hewan.',
            'care_tips' => [
                'Pastikan air minum bersih selalu tersedia.',
                'Pantau nafsu makan, frekuensi muntah/diare, dan aktivitas hewan.',
                'Jangan memberikan obat manusia tanpa resep dokter hewan.',
            ],
            'recommended_service_id' => null,
            'recommended_doctor_id' => null,
            'recommendation_reason' => 'Pemeriksaan umum disarankan untuk evaluasi klinis menyeluruh.',
            'sources_used' => ['katalog_layanan', 'jadwal_dokter'],
            'vaccine_alert' => null,
            'user_decision' => 'pending',
            'decision_note' => null,
            'decided_at' => null,
        ];
    }
}
