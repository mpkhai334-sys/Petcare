<?php

namespace App\Services\Ai;

class LocalPetCareAiEngine
{
    public const MODEL_NAME = 'petcare-rule-v1';

    /**
     * @var array<string, list<string>>
     */
    private const URGENCY_KEYWORDS = [
        'emergency' => [
            'kejang', 'seizure', 'sesak', 'sulit bernapas', 'susah napas', 'tidak sadar', 'pingsan',
            'pendarahan deras', 'berdarah banyak', 'keracunan', 'tertabrak', 'patah tulang', 'kebiruan',
            'collapse', 'choking', 'poison',
        ],
        'high' => [
            'muntah darah', 'diare berdarah', 'bab berdarah', 'demam tinggi', 'panas tinggi',
            'luka dalam', 'luka terbuka', 'muntah terus', 'tidak mau makan 2', 'tidak makan 3',
            'dehidrasi', 'bengkak parah', 'nanah', 'infeksi parah', 'kesakitan', 'bloody',
        ],
        'medium' => [
            'muntah', 'diare', 'mencret', 'batuk', 'bersin', 'pilek', 'gatal', 'jamur', 'kutu',
            'telinga', 'garuk', 'kemerahan', 'bulu rontok', 'gigi', 'gusi', 'bau mulut', 'karang gigi',
            'lemas', 'lesu', 'tidak nafsu makan', 'kurang nafsu makan', 'pincang', 'mata berair',
            'belekan', 'benjolan', 'luka',
        ],
    ];

    /**
     * @param  array<string, mixed>  $context
     * @return array{
     *     urgency_level: string,
     *     summary: string,
     *     care_tips: list<string>,
     *     recommended_service_id: int|null,
     *     recommended_doctor_id: int|null,
     *     recommendation_reason: string
     * }
     */
    public function analyzeTriage(array $context): array
    {
        $symptoms = strtolower(trim((string) ($context['symptoms'] ?? '')));
        $durationDays = isset($context['duration_days']) && is_numeric($context['duration_days'])
            ? (int) $context['duration_days']
            : null;
        $services = is_array($context['services'] ?? null) ? $context['services'] : [];
        $doctors = is_array($context['doctors'] ?? null) ? $context['doctors'] : [];

        $urgency = $this->detectUrgency($symptoms, $durationDays);
        $domain = $this->detectClinicalDomain($symptoms, $urgency);

        $recommendedService = $this->matchService($services, $domain);
        $recommendedDoctor = $this->matchDoctor($doctors, $domain);

        return [
            'urgency_level' => $urgency,
            'summary' => $this->buildTriageSummary($urgency, $domain, $context['pet'] ?? null),
            'care_tips' => $this->buildCareTips($urgency, $domain),
            'recommended_service_id' => $recommendedService !== null ? (int) $recommendedService['id'] : null,
            'recommended_doctor_id' => $recommendedDoctor !== null ? (int) $recommendedDoctor['id'] : null,
            'recommendation_reason' => $this->buildRecommendationReason($recommendedService, $recommendedDoctor, $domain, $urgency),
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array{
     *     executive_summary: string,
     *     key_findings: list<string>,
     *     recommended_actions: list<array{priority: string, title: string, rationale: string}>
     * }
     */
    public function analyzeClinicInsight(array $snapshot): array
    {
        $scope = (string) ($snapshot['scope'] ?? 'clinic');
        $metrics = is_array($snapshot['metrics'] ?? null) ? $snapshot['metrics'] : [];
        $topTreatments = is_array($snapshot['top_treatments'] ?? null) ? $snapshot['top_treatments'] : [];
        $species = is_array($snapshot['species_distribution'] ?? null) ? $snapshot['species_distribution'] : [];

        $periodTotal = (int) ($metrics['bookings_in_period'] ?? 0);
        $completed = (int) ($metrics['completed_in_period'] ?? 0);
        $cancelled = (int) ($metrics['cancelled_in_period'] ?? 0);
        $pending = (int) ($metrics['pending_in_period'] ?? 0);
        $revenue = (float) ($metrics['revenue_in_period'] ?? 0.0);
        $growth = (float) ($metrics['growth_percent'] ?? 0.0);
        $overdueVaccines = (int) ($metrics['overdue_vaccines'] ?? 0);
        $upcomingVaccines = (int) ($metrics['upcoming_vaccines_7d'] ?? 0);

        $scopeText = $scope === 'doctor' ? 'praktik dokter pribadi' : ($scope === 'doctor_filtered' ? 'dokter terpilih' : 'klinik secara keseluruhan');

        if ($periodTotal === 0 && $overdueVaccines === 0 && $upcomingVaccines === 0) {
            return [
                'executive_summary' => "Belum terdapat data kunjungan aktif pada {$scopeText} untuk periode yang dipilih. Sistem siap memantau tren begitu janji temu atau catatan vaksinasi mulai masuk.",
                'key_findings' => [
                    'Total booking pada periode ini masih 0 dengan pendapatan terealisasi Rp0.',
                    'Belum ada jadwal booster vaksin yang jatuh tempo atau mendekati batas waktu.',
                    'Kapasitas jadwal dokter dan ruangan saat ini tersedia penuh untuk penerimaan pasien baru.',
                ],
                'recommended_actions' => [
                    [
                        'priority' => 'medium',
                        'title' => 'Aktifkan promosi booking mandiri via Customer Portal',
                        'rationale' => 'Dorong pemilik hewan memanfaatkan portal pendaftaran dan Asisten AI untuk mengisi slot kunjungan awal.',
                    ],
                    [
                        'priority' => 'low',
                        'title' => 'Verifikasi kelengkapan katalog layanan & jadwal dokter',
                        'rationale' => 'Pastikan seluruh layanan aktif dan spesialisasi dokter sudah terdata agar rekomendasi pelanggan akurat.',
                    ],
                    [
                        'priority' => 'low',
                        'title' => 'Lengkapi pencatatan Buku Vaksin Digital pasien eksisting',
                        'rationale' => 'Pencatatan jadwal booster membantu sistem mengingatkan kontrol ulang secara otomatis.',
                    ],
                ],
            ];
        }

        $completionRate = $periodTotal > 0 ? round(($completed / $periodTotal) * 100, 1) : 0.0;
        $cancellationRate = $periodTotal > 0 ? round(($cancelled / $periodTotal) * 100, 1) : 0.0;
        $formattedRevenue = 'Rp'.number_format($revenue, 0, ',', '.');
        $growthLabel = $growth >= 0 ? '+'.$growth.'%' : $growth.'%';

        $executiveSummary = "Pada {$scopeText}, tercatat {$periodTotal} booking ({$completed} selesai / {$completionRate}%) dengan pendapatan terealisasi {$formattedRevenue} dan pertumbuhan bulanan {$growthLabel}.";

        $findings = [];
        $topService = $topTreatments[0] ?? null;
        if (is_array($topService) && isset($topService['name'])) {
            $findings[] = "Layanan paling diminati adalah {$topService['name']} ({$topService['bookings_count']} booking, {$topService['percentage']}% dari total non-batal).";
        } else {
            $findings[] = "Tercatat {$periodTotal} booking pada periode berjalan dengan tingkat penyelesaian {$completionRate}%.";
        }

        $dominantSpecies = collect($species)->sortByDesc('count')->first();
        if (is_array($dominantSpecies) && (int) ($dominantSpecies['count'] ?? 0) > 0) {
            $speciesLabel = match ($dominantSpecies['species'] ?? 'other') {
                'dog' => 'Anjing',
                'cat' => 'Kucing',
                default => 'Hewan Lainnya',
            };
            $findings[] = "Pasien didominasi spesies {$speciesLabel} sebanyak {$dominantSpecies['count']} ekor ({$dominantSpecies['percentage']}%).";
        } else {
            $findings[] = "Rasio pembatalan periode ini berada di angka {$cancellationRate}% dengan {$pending} booking menunggu konfirmasi.";
        }

        if ($overdueVaccines > 0 || $upcomingVaccines > 0) {
            $findings[] = "Terdapat {$overdueVaccines} booster vaksin lewat jatuh tempo dan {$upcomingVaccines} booster yang jatuh tempo dalam 7 hari ke depan.";
        } else {
            $findings[] = "Status antrean saat ini mencatat {$pending} booking berstatus pending dan tingkat pembatalan {$cancellationRate}%.";
        }

        $actions = [];

        if ($overdueVaccines > 0 || $upcomingVaccines > 0) {
            $actions[] = [
                'priority' => 'high',
                'title' => 'Tindak lanjuti pengingat booster vaksin pasien',
                'rationale' => "Hubungi pemilik hewan lewat Chat Klinik untuk {$overdueVaccines} booster terlambat dan {$upcomingVaccines} jadwal 7 hari ke depan agar tingkat kunjungan ulang meningkat.",
            ];
        }

        if ($pending > 0) {
            $actions[] = [
                'priority' => $pending >= 5 ? 'high' : 'medium',
                'title' => "Konfirmasi segera {$pending} booking berstatus pending",
                'rationale' => 'Konfirmasi cepat mengurangi risiko pembatalan mendadak dan memastikan alokasi ruang tindakan tidak bentrok.',
            ];
        }

        if ($cancellationRate >= 20.0) {
            $actions[] = [
                'priority' => 'high',
                'title' => 'Evaluasi penyebab tingginya pembatalan janji temu',
                'rationale' => "Tingkat pembatalan mencapai {$cancellationRate}%; tinjau ulang jeda konfirmasi jadwal dan jam praktik favorit pelanggan.",
            ];
        }

        if (is_array($topService) && isset($topService['name'])) {
            $actions[] = [
                'priority' => 'medium',
                'title' => "Optimalkan ketersediaan slot & stok untuk {$topService['name']}",
                'rationale' => "Sebagai kontributor utama ({$topService['bookings_count']} kunjungan), menjaga kelancaran layanan ini langsung berdampak pada pendapatan klinik.",
            ];
        }

        $actions[] = [
            'priority' => 'low',
            'title' => 'Pertahankan evaluasi berkala jadwal dokter & ruang tindakan',
            'rationale' => 'Pantau distribusi kunjungan harian untuk menyeimbangkan beban kerja antar dokter hewan secara merata.',
        ];

        return [
            'executive_summary' => $executiveSummary,
            'key_findings' => array_slice($findings, 0, 3),
            'recommended_actions' => array_slice($actions, 0, 3),
        ];
    }

    private function detectUrgency(string $symptoms, ?int $durationDays): string
    {
        foreach (self::URGENCY_KEYWORDS['emergency'] as $keyword) {
            if (str_contains($symptoms, $keyword)) {
                return 'emergency';
            }
        }

        foreach (self::URGENCY_KEYWORDS['high'] as $keyword) {
            if (str_contains($symptoms, $keyword)) {
                return 'high';
            }
        }

        $mediumMatches = 0;
        foreach (self::URGENCY_KEYWORDS['medium'] as $keyword) {
            if (str_contains($symptoms, $keyword)) {
                $mediumMatches++;
            }
        }

        if ($mediumMatches > 0) {
            if (($durationDays !== null && $durationDays >= 5) || $mediumMatches >= 3) {
                return 'high';
            }

            return 'medium';
        }

        if ($durationDays !== null && $durationDays >= 7) {
            return 'medium';
        }

        return 'low';
    }

    private function detectClinicalDomain(string $symptoms, string $urgency): string
    {
        if (preg_match('/gigi|gusi|mulut|karang gigi|dental|taring/i', $symptoms) === 1) {
            return 'dental';
        }

        if (preg_match('/steril|kastrasi|operasi|bedah|patah|luka dalam|luka terbuka|benjolan|tumor/i', $symptoms) === 1) {
            return 'surgery';
        }

        if (preg_match('/gatal|jamur|kutu|kulit|kemerahan|bulu rontok|telinga|garuk|scabies|dermat/i', $symptoms) === 1) {
            return 'dermatology';
        }

        if (preg_match('/vaksin|booster|rabies|tricat|imunisasi/i', $symptoms) === 1 && $urgency === 'low') {
            return 'vaccination';
        }

        if ($urgency === 'emergency' || $urgency === 'high' || preg_match('/darah|demam|kejang|sesak|lab|tes darah|muntah|diare/i', $symptoms) === 1) {
            return 'diagnostics';
        }

        return 'general';
    }

    /**
     * @param  list<array<string, mixed>>  $services
     * @return array<string, mixed>|null
     */
    private function matchService(array $services, string $domain): ?array
    {
        if ($services === []) {
            return null;
        }

        $preferredTerms = match ($domain) {
            'dental' => ['dental', 'gigi'],
            'surgery' => ['bedah', 'surgery', 'spay', 'neuter'],
            'vaccination' => ['vaksin', 'preventif'],
            'diagnostics' => ['diagnostik', 'diagnostic', 'lab'],
            default => ['umum', 'check-up', 'check up', 'general'],
        };

        foreach ($preferredTerms as $term) {
            foreach ($services as $service) {
                $haystack = strtolower(($service['name'] ?? '').' '.($service['category'] ?? ''));
                if (str_contains($haystack, $term)) {
                    return $service;
                }
            }
        }

        // Secondary fallback: prefer General / Umum if available
        foreach ($services as $service) {
            $haystack = strtolower(($service['name'] ?? '').' '.($service['category'] ?? ''));
            if (str_contains($haystack, 'umum') || str_contains($haystack, 'check')) {
                return $service;
            }
        }

        return $services[0];
    }

    /**
     * @param  list<array<string, mixed>>  $doctors
     * @return array<string, mixed>|null
     */
    private function matchDoctor(array $doctors, string $domain): ?array
    {
        if ($doctors === []) {
            return null;
        }

        $preferredSpec = match ($domain) {
            'dental' => ['gigi', 'mulut', 'dental'],
            'dermatology' => ['dermatologi', 'kulit'],
            'surgery' => ['bedah', 'surgery'],
            default => [],
        };

        $sortedByLoad = $doctors;
        usort($sortedByLoad, static function (array $a, array $b): int {
            $loadCmp = ((int) ($a['today_bookings_count'] ?? 0)) <=> ((int) ($b['today_bookings_count'] ?? 0));
            if ($loadCmp !== 0) {
                return $loadCmp;
            }

            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });

        if ($preferredSpec !== []) {
            foreach ($sortedByLoad as $doctor) {
                $spec = strtolower((string) ($doctor['specialization'] ?? ''));
                foreach ($preferredSpec as $term) {
                    if (str_contains($spec, $term)) {
                        return $doctor;
                    }
                }
            }
        }

        return $sortedByLoad[0];
    }

    /**
     * @param  array<string, mixed>|null  $pet
     */
    private function buildTriageSummary(string $urgency, string $domain, ?array $pet): string
    {
        $speciesLabel = match ($pet['species'] ?? null) {
            'dog' => 'anjing',
            'cat' => 'kucing',
            'other' => 'hewan peliharaan',
            default => 'hewan peliharaan Anda',
        };

        $domainLabel = match ($domain) {
            'dental' => 'area gigi dan rongga mulut',
            'dermatology' => 'area kulit, bulu, atau telinga',
            'surgery' => 'kondisi bedah atau cedera fisik',
            'vaccination' => 'kebutuhan pencegahan dan vaksinasi',
            'diagnostics' => 'pemeriksaan fisik dan penunjang diagnostik',
            default => 'pemeriksaan kesehatan umum',
        };

        return match ($urgency) {
            'emergency' => "Keluhan pada {$speciesLabel} mengandung tanda gawat darurat yang memerlukan penanganan dokter hewan SEGERA. Fokus awal mengarah pada {$domainLabel}.",
            'high' => "Keluhan pada {$speciesLabel} termasuk prioritas tinggi dan sebaiknya diperiksakan ke klinik hari ini. Area perhatian utama mengarah pada {$domainLabel}.",
            'medium' => "Keluhan pada {$speciesLabel} menunjukkan indikasi awal pada {$domainLabel} yang disarankan untuk segera dievaluasi oleh dokter hewan.",
            default => "Keluhan pada {$speciesLabel} tergolong ringan atau bersifat preventif pada {$domainLabel}. Anda dapat menjadwalkan kunjungan rutin ke klinik.",
        };
    }

    /**
     * @return list<string>
     */
    private function buildCareTips(string $urgency, string $domain): array
    {
        if ($urgency === 'emergency') {
            return [
                'Segera bawa hewan ke klinik hewan terdekat dan hubungi staf klinik terlebih dahulu.',
                'Jaga hewan tetap tenang, hangat, dan pastikan jalan napasnya tidak terhalang selama perjalanan.',
                'Jangan memaksa memberi makan, minum, atau obat manusia sebelum diperiksa dokter hewan.',
            ];
        }

        if ($urgency === 'high') {
            return [
                'Jadwalkan pemeriksaan dokter hewan sesegera mungkin pada hari yang sama.',
                'Pastikan akses air minum bersih tetap tersedia dan pisahkan hewan di ruangan tenang untuk pemantauan.',
                'Catat frekuensi gejala (muntah, diare, atau perubahan perilaku) untuk disampaikan ke dokter; hindari obat tanpa resep.',
            ];
        }

        if ($domain === 'dermatology') {
            return [
                'Jaga area kulit atau telinga tetap bersih dan kering, serta hindari mengoleskan salep manusia.',
                'Cegah hewan menggaruk berlebihan agar tidak memicu luka sekunder sebelum pemeriksaan.',
                'Catat pakan baru atau perubahan lingkungan terakhir sebagai informasi tambahan bagi dokter.',
            ];
        }

        if ($domain === 'dental') {
            return [
                'Berikan makanan bertekstur lunak sementara bila hewan tampak tidak nyaman saat mengunyah.',
                'Hindari memaksa membuka rahang atau membersihkan karang gigi dengan benda tajam di rumah.',
                'Jadwalkan pemeriksaan gigi rutin agar dokter dapat mengevaluasi kondisi gusi dan mulut secara aman.',
            ];
        }

        return [
            'Pastikan kebutuhan air minum bersih dan istirahat hewan tetap terjaga.',
            'Pantau nafsu makan, aktivitas, serta perubahan gejala hingga jadwal pemeriksaan tiba.',
            'Hindari pemberian obat manusia tanpa arahan langsung dari dokter hewan.',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $service
     * @param  array<string, mixed>|null  $doctor
     */
    private function buildRecommendationReason(?array $service, ?array $doctor, string $domain, string $urgency): string
    {
        $parts = [];

        if ($service !== null) {
            $parts[] = "Layanan {$service['name']} dipilih karena sesuai dengan kategori keluhan ({$domain}) dan tingkat urgensi {$urgency}.";
        } else {
            $parts[] = 'Belum ada layanan aktif di katalog klinik untuk direkomendasikan otomatis.';
        }

        if ($doctor !== null) {
            $spec = trim((string) ($doctor['specialization'] ?? 'Dokter Hewan'));
            $parts[] = "Dokter dengan spesialisasi {$spec} direkomendasikan dengan mempertimbangkan kecocokan bidang dan keseimbangan antrean hari ini.";
        }

        return implode(' ', $parts);
    }
}
