<?php

namespace Tests\Unit\Services;

use App\Models\Booking;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Models\VaccinationRecord;
use App\Services\Ai\GeminiAiClient;
use App\Services\Ai\LocalPetCareAiEngine;
use App\Services\Ai\PetCareAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PetCareAiServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_engine_detects_emergency_symptoms_and_matches_active_service_and_doctor(): void
    {
        $engine = app(LocalPetCareAiEngine::class);

        $result = $engine->analyzeTriage([
            'symptoms' => 'Anjing saya kejang dan sesak napas mendadak sejak 1 jam lalu',
            'duration_days' => 0,
            'pet' => ['species' => 'dog', 'breed' => 'Beagle', 'age_months' => 24, 'weight_kg' => 9.5],
            'services' => [
                ['id' => 1, 'name' => 'Vaksinasi', 'category' => 'Preventif', 'duration_minutes' => 30],
                ['id' => 2, 'name' => 'Diagnostics & Lab Test', 'category' => 'Diagnostik', 'duration_minutes' => 45],
                ['id' => 3, 'name' => 'General Check-Up', 'category' => 'Umum', 'duration_minutes' => 30],
            ],
            'doctors' => [
                ['id' => 10, 'specialization' => 'Bedah Hewan', 'today_bookings_count' => 1],
                ['id' => 11, 'specialization' => 'Gigi & Mulut Hewan', 'today_bookings_count' => 0],
            ],
        ]);

        $this->assertSame('emergency', $result['urgency_level']);
        $this->assertSame(2, $result['recommended_service_id']);
        $this->assertNotEmpty($result['care_tips']);
        $this->assertNotEmpty($result['summary']);
    }

    public function test_local_engine_balances_doctor_recommendation_by_daily_booking_load(): void
    {
        $engine = app(LocalPetCareAiEngine::class);

        $result = $engine->analyzeTriage([
            'symptoms' => 'Kucing mau cek rutin kesehatan umum dan timbang berat badan',
            'duration_days' => null,
            'pet' => ['species' => 'cat', 'breed' => 'Domestic', 'age_months' => 12, 'weight_kg' => 3.8],
            'services' => [
                ['id' => 1, 'name' => 'General Check-Up', 'category' => 'Umum', 'duration_minutes' => 30],
            ],
            'doctors' => [
                ['id' => 10, 'specialization' => 'Bedah Hewan', 'today_bookings_count' => 4],
                ['id' => 11, 'specialization' => 'Dermatologi Hewan', 'today_bookings_count' => 1],
                ['id' => 12, 'specialization' => 'Gigi & Mulut Hewan', 'today_bookings_count' => 3],
            ],
        ]);

        $this->assertSame('low', $result['urgency_level']);
        $this->assertSame(1, $result['recommended_service_id']);
        $this->assertSame(11, $result['recommended_doctor_id']);
    }

    public function test_gemini_client_sends_key_in_header_not_query_string_and_parses_json(): void
    {
        config()->set('services.gemini', [
            'api_key' => 'test-secret-key-999',
            'model' => 'gemini-2.5-flash',
            'timeout' => 10,
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'urgency_level' => 'medium',
                                        'summary' => 'Perlu pemeriksaan dermatologi.',
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $client = app(GeminiAiClient::class);
        $parsed = $client->generateStructuredJson(
            'System prompt',
            'User prompt',
            ['type' => 'OBJECT', 'properties' => ['urgency_level' => ['type' => 'STRING']]],
        );

        $this->assertSame('medium', $parsed['urgency_level']);

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/models/gemini-2.5-flash:generateContent')
                && ! str_contains($request->url(), 'test-secret-key-999')
                && $request->header('x-goog-api-key') === ['test-secret-key-999'];
        });
    }

    public function test_petcare_ai_service_strips_all_owner_pii_from_gemini_payload(): void
    {
        config()->set('services.gemini', [
            'api_key' => 'secret-gemini-key',
            'model' => 'gemini-2.5-flash',
            'timeout' => 10,
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        $owner = Owner::factory()->create([
            'name' => 'Rahasia Pemilik Rahmawati',
            'email' => 'rahasia.owner@private.test',
            'phone' => '081999888777',
            'address' => 'Jl. Rahasia Negara No. 99 Palembang',
        ]);
        $pet = Pet::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Mochi',
            'species' => 'cat',
            'breed' => 'Persian',
        ]);
        $service = Service::factory()->create(['name' => 'General Check-Up', 'category' => 'Umum', 'is_active' => true]);
        $doctor = User::factory()->doctor('Dermatologi Hewan')->create(['email' => 'dokter.rahasia@petcare.id']);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'urgency_level' => 'medium',
                                        'summary' => 'Indikasi iritasi kulit ringan yang perlu diperiksa dokter hewan.',
                                        'care_tips' => [
                                            'Jaga area kulit tetap kering dan bersih.',
                                            'Hindari penggunaan salep manusia tanpa resep dokter.',
                                        ],
                                        'recommended_service_id' => $service->id,
                                        'recommended_doctor_id' => $doctor->id,
                                        'recommendation_reason' => 'Sesuai keluhan kulit dengan spesialisasi dermatologi.',
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $aiService = app(PetCareAiService::class);
        $log = $aiService->runTriage($owner, $pet, 'Kucing sering menggaruk telinga dan ada kemerahan di kulit.', 3);

        $this->assertSame('gemini', $log->engine);
        $this->assertSame('gemini-2.5-flash', $log->model_name);
        $this->assertNull($log->fallback_reason);
        $this->assertSame($service->id, $log->recommended_service_id);
        $this->assertSame($doctor->id, $log->recommended_doctor_id);

        Http::assertSent(function (Request $request): bool {
            $body = $request->body();

            return ! str_contains($body, 'Rahasia Pemilik Rahmawati')
                && ! str_contains($body, 'rahasia.owner@private.test')
                && ! str_contains($body, '081999888777')
                && ! str_contains($body, 'Jl. Rahasia Negara No. 99 Palembang')
                && ! str_contains($body, 'dokter.rahasia@petcare.id');
        });
    }

    public function test_petcare_ai_service_sanitizes_invalid_or_inactive_ids_from_gemini(): void
    {
        config()->set('services.gemini', [
            'api_key' => 'secret-gemini-key',
            'model' => 'gemini-2.5-flash',
            'timeout' => 10,
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        $owner = Owner::factory()->create();
        $activeService = Service::factory()->create(['name' => 'Dental Treatment', 'category' => 'Dental', 'is_active' => true]);
        $inactiveService = Service::factory()->create(['name' => 'Layanan Nonaktif', 'category' => 'Dental', 'is_active' => false]);
        $activeDoctor = User::factory()->doctor('Gigi & Mulut Hewan')->create(['is_active' => true]);
        $inactiveDoctor = User::factory()->doctor('Gigi & Mulut Hewan')->create(['is_active' => false]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                [
                                    'text' => json_encode([
                                        'urgency_level' => 'medium',
                                        'summary' => 'Perlu pemeriksaan gigi dan mulut.',
                                        'care_tips' => ['Berikan makanan lunak sementara.', 'Jadwalkan pemeriksaan gigi.'],
                                        'recommended_service_id' => $inactiveService->id,
                                        'recommended_doctor_id' => $inactiveDoctor->id,
                                        'recommendation_reason' => 'Keluhan bau mulut dan gusi bengkak.',
                                    ]),
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $log = app(PetCareAiService::class)->runTriage(
            $owner,
            null,
            'Gusi anjing bengkak dan bau mulut cukup menyengat sejak 4 hari terakhir.',
            4,
        );

        $this->assertSame('gemini', $log->engine);
        $this->assertSame($activeService->id, $log->recommended_service_id);
        $this->assertSame($activeDoctor->id, $log->recommended_doctor_id);
    }

    public function test_vaccine_alert_deduplicates_latest_dose_per_vaccine_name(): void
    {
        config()->set('services.gemini.api_key', null);

        $owner = Owner::factory()->create();
        $pet = Pet::factory()->create(['owner_id' => $owner->id, 'species' => 'cat']);
        $doctor = User::factory()->doctor('Bedah Hewan')->create();
        $service = Service::factory()->create(['name' => 'Vaksinasi', 'category' => 'Preventif', 'is_active' => true]);

        // Dosis lama sudah lewat jatuh tempo
        VaccinationRecord::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
            'vaccine_name' => 'Tricat',
            'administered_at' => now()->subYear()->toDateString(),
            'next_due_date' => now()->subMonths(2)->toDateString(),
        ]);

        // Dosis booster terbaru untuk vaksin yang sama masih lama jatuh temponya (tidak boleh dianggap overdue)
        VaccinationRecord::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
            'vaccine_name' => 'Tricat',
            'administered_at' => now()->subDays(10)->toDateString(),
            'next_due_date' => now()->addMonths(11)->toDateString(),
        ]);

        // Vaksin berbeda yang memang lewat jatuh tempo
        VaccinationRecord::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
            'vaccine_name' => 'Rabies',
            'administered_at' => now()->subYear()->toDateString(),
            'next_due_date' => now()->subDays(5)->toDateString(),
        ]);

        // Buat 1 booking hari ini agar query beban dokter ikut teruji
        Booking::factory()->create([
            'owner_id' => $owner->id,
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => now()->toDateString(),
            'status' => 'confirmed',
        ]);

        $log = app(PetCareAiService::class)->runTriage(
            $owner,
            $pet,
            'Kucing ingin cek kesehatan rutin dan periksa jadwal vaksin.',
            0,
        );

        $this->assertSame('local_fallback', $log->engine);
        $this->assertNotNull($log->vaccine_alert);
        $this->assertStringContainsString('Rabies', $log->vaccine_alert);
        $this->assertStringNotContainsString('Tricat', $log->vaccine_alert);
        $this->assertContains('buku_vaksin', $log->sources_used);
    }
}
