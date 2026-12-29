<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\DoctorSchedule;
use App\Models\MedicalRecord;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Models\VaccinationRecord;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = trim((string) config('app.seed_default_password', 'password'));

        if (app()->isProduction() && ($defaultPassword === '' || $defaultPassword === 'password' || strlen($defaultPassword) < 10)) {
            throw new RuntimeException(
                'SEED_DEFAULT_PASSWORD wajib diset minimal 10 karakter (bukan "password") saat seeding di environment production.'
            );
        }

        // ── 1. Users ─────────────────────────────────────────────
        $admin = User::firstOrCreate(
            ['email' => 'admin@petcare.id'],
            [
                'name' => 'Admin PetCare',
                'password' => Hash::make($defaultPassword),
                'role' => 'admin',
                'specialization' => null,
                'is_active' => true,
            ],
        );

        $doctors = collect([
            ['name' => 'Dr. Andi Pratama',   'email' => 'andi@petcare.id',   'specialization' => 'Bedah Hewan'],
            ['name' => 'Dr. Sari Dewi',      'email' => 'sari@petcare.id',   'specialization' => 'Dermatologi Hewan'],
            ['name' => 'Dr. Budi Santoso',   'email' => 'budi@petcare.id',   'specialization' => 'Gigi & Mulut Hewan'],
        ])->map(fn ($d) => User::firstOrCreate(
            ['email' => $d['email']],
            [
                'name' => $d['name'],
                'password' => Hash::make($defaultPassword),
                'role' => 'doctor',
                'specialization' => $d['specialization'],
                'is_active' => true,
            ],
        ));

        // ── 1B. Jadwal Praktik Spesifik Dokter ───────────────────
        $doctorScheduleTemplates = [
            'andi@petcare.id' => [
                [1, '08:00:00', '12:00:00'], [1, '13:00:00', '17:00:00'],
                [2, '08:00:00', '12:00:00'], [2, '13:00:00', '17:00:00'],
                [3, '08:00:00', '12:00:00'], [3, '13:00:00', '17:00:00'],
                [4, '08:00:00', '12:00:00'], [4, '13:00:00', '17:00:00'],
                [5, '08:00:00', '12:00:00'], [5, '13:00:00', '17:00:00'],
            ],
            'sari@petcare.id' => [
                [2, '09:00:00', '13:00:00'], [2, '14:00:00', '18:00:00'],
                [3, '09:00:00', '13:00:00'], [3, '14:00:00', '18:00:00'],
                [4, '09:00:00', '13:00:00'], [4, '14:00:00', '18:00:00'],
                [5, '09:00:00', '13:00:00'], [5, '14:00:00', '18:00:00'],
                [6, '09:00:00', '15:00:00'],
            ],
            'budi@petcare.id' => [
                [1, '09:00:00', '15:00:00'],
                [3, '09:00:00', '15:00:00'],
                [5, '09:00:00', '15:00:00'],
                [6, '08:00:00', '14:00:00'],
            ],
        ];

        foreach ($doctors as $doc) {
            if (! $doc->schedules()->exists() && isset($doctorScheduleTemplates[$doc->email])) {
                foreach ($doctorScheduleTemplates[$doc->email] as [$day, $start, $end]) {
                    DoctorSchedule::create([
                        'doctor_id' => $doc->id,
                        'day_of_week' => $day,
                        'start_time' => $start,
                        'end_time' => $end,
                        'slot_interval_minutes' => 30,
                        'is_active' => true,
                    ]);
                }
            }
        }

        // ── 2. Services ───────────────────────────────────────────
        $services = collect([
            ['name' => 'Vaksinasi',              'category' => 'Preventif',  'price' => 150000,  'duration_minutes' => 30],
            ['name' => 'General Check-Up',       'category' => 'Umum',       'price' => 100000,  'duration_minutes' => 30],
            ['name' => 'Spay & Neuter Surgery',  'category' => 'Bedah',      'price' => 1500000, 'duration_minutes' => 120],
            ['name' => 'Diagnostics & Lab Test', 'category' => 'Diagnostik', 'price' => 250000,  'duration_minutes' => 45],
            ['name' => 'Dental Treatment',       'category' => 'Dental',     'price' => 500000,  'duration_minutes' => 90],
        ])->map(fn ($s) => Service::firstOrCreate(
            ['name' => $s['name']],
            [...$s, 'is_active' => true],
        ));

        // ── 3. Rooms ──────────────────────────────────────────────
        $rooms = collect([
            ['name' => 'Surgical Room',  'type' => 'Bedah'],
            ['name' => 'Dental Room',    'type' => 'Dental'],
            ['name' => 'Exam Room 1',    'type' => 'Umum'],
        ])->map(fn ($r) => Room::firstOrCreate(
            ['name' => $r['name']],
            [...$r, 'is_active' => true],
        ));

        if (Owner::exists()) {
            return;
        }

        // ── 4. Owners & Pets (20 owner, masing-masing 1–2 pets) ──
        $ownerData = [
            ['Budi Raharjo', '081234567890'], ['Citra Lestari', '082345678901'],
            ['Dian Purnomo', '083456789012'], ['Eko Wahyudi',   '084567890123'],
            ['Fitri Anjani', '085678901234'], ['Galih Saputra', '086789012345'],
            ['Hana Kusuma',  '087890123456'], ['Irwan Hidayat', '088901234567'],
            ['Joko Wibowo',  '089012345678'], ['Kartika Sari',  '081122334455'],
            ['Lina Marlina', '082233445566'], ['Mira Susanti',  '083344556677'],
            ['Nanda Putra',  '084455667788'], ['Oki Firmansyah', '085566778899'],
            ['Putri Rahayu', '086677889900'], ['Qori Amelia',   '087788990011'],
            ['Rudi Setiawan', '088899001122'], ['Sinta Permata', '089900112233'],
            ['Tono Basuki',  '081011121314'], ['Umi Kalsum',    '082122232425'],
        ];

        $petNames = [
            'Mochi', 'Milo', 'Luna', 'Bruno', 'Oreo', 'Ciko', 'Kiki', 'Neko',
            'Boby', 'Puffy', 'Cinnamon', 'Choco', 'Bella', 'Max', 'Simba', 'Toby',
            'Kuro', 'Sora', 'Bubu', 'Lulu', 'Zorro', 'Koko', 'Mimi', 'Leo',
            'Nala', 'Moka', 'Biscuit', 'Snowy', 'Rico', 'Peanut', 'Kira', 'Miko',
            'Boba', 'Yuki', 'Piko', 'Taro', 'Poppy', 'Loki', 'Ruby', 'Mambo',
        ];

        $speciesList = ['dog', 'cat', 'other'];
        $genderList = ['male', 'female'];
        $breedDog = ['Labrador', 'Poodle', 'Shih Tzu', 'Beagle', 'Golden Retriever'];
        $breedCat = ['Persian', 'Maine Coon', 'Domestic', 'Siamese', 'Angora'];

        $pets = collect();
        $petNameIndex = 0;

        foreach ($ownerData as [$ownerName, $phone]) {
            $owner = Owner::create(['name' => $ownerName, 'phone' => $phone]);

            $count = random_int(1, 2);
            for ($i = 0; $i < $count; $i++) {
                $species = $speciesList[array_rand($speciesList)];
                $breed = match ($species) {
                    'dog' => $breedDog[array_rand($breedDog)],
                    'cat' => $breedCat[array_rand($breedCat)],
                    default => null,
                };
                $birthDate = Carbon::now()->subDays(random_int(45, 2900))->format('Y-m-d');
                $pets->push(Pet::create([
                    'owner_id' => $owner->id,
                    'name' => $petNames[$petNameIndex % count($petNames)],
                    'species' => $species,
                    'breed' => $breed,
                    'gender' => $genderList[array_rand($genderList)],
                    'birth_date' => $birthDate,
                    'weight' => round(random_int(10, 350) / 10, 1),
                ]));
                $petNameIndex++;
            }
        }

        // ── 5. Bookings (50) ──────────────────────────────────────
        $statuses = ['pending', 'confirmed', 'in_progress', 'done', 'cancelled'];
        $allDoctors = $doctors->values();
        $allPets = $pets->values();

        $complaints = [
            'Nafsu makan menurun sejak 2 hari terakhir dan terlihat lesu.',
            'Jadwal vaksinasi tahunan rutin dan pemeriksaan kondisi umum.',
            'Sering menggaruk area telinga dan muncul kemerahan pada kulit.',
            'Bau mulut menyengat dan terdapat karang gigi yang menebal.',
            'Konsultasi persiapan prosedur sterilisasi dan pemeriksaan pra-bedah.',
            'Muntah ringan setelah makan dan feses agak lembek sejak kemarin.',
            'Pemeriksaan rutin pasca pemulihan serta cek berat badan berkala.',
            'Bulu rontok cukup banyak di bagian punggung dan sekitar leher.',
        ];

        $diagnoses = [
            'Kondisi umum stabil, layak diberikan vaksinasi booster tahunan.',
            'Dermatitis alergi ringan disertai iritasi lokal pada permukaan kulit.',
            'Kalkulus dental derajat sedang dengan gingivitis ringan.',
            'Gastritis ringan kemungkinan akibat perubahan pola makan mendadak.',
            'Otitis eksterna ringan akibat penumpukan serumen di liang telinga.',
            'Hasil pemeriksaan fisik dan parameter vital dalam batas normal.',
        ];

        $treatments = [
            'Pemberian vaksin sesuai jadwal dan observasi reaksi pasca suntik 15 menit.',
            'Pembersihan area kulit terdampak serta aplikasi salep antiinflamasi topikal.',
            'Tindakan scaling ultrasonik, pemolesan gigi, dan pembilasan antiseptik oral.',
            'Pemberian terapi suportif saluran cerna dan edukasi diet lunak 3 hari.',
            'Pembersihan liang telinga dengan cairan pembersih khusus dan tetes telinga.',
            'Pemeriksaan fisik menyeluruh, pengecekan suhu tubuh, dan suplementasi vitamin.',
        ];

        $prescriptions = [
            'Vitamin nafsu makan 1x sehari selama 7 hari setelah makan.',
            'Salep topikal dioles tipis 2x sehari pada area kemerahan selama 5 hari.',
            'Obat tetes telinga 2 tetes tiap pagi dan malam selama 7 hari.',
            'Probiotik hewan 1 sachet dicampur pakan basah 1x sehari selama 5 hari.',
        ];

        $bookingCounter = [];

        for ($i = 0; $i < 50; $i++) {
            $pet = $allPets->random();
            $service = $services->random();
            $doctor = $allDoctors->random();
            $date = Carbon::now()->subDays(random_int(0, 90))->format('Y-m-d');
            $startHour = random_int(8, 16);
            $startTime = sprintf('%02d:00:00', $startHour);
            $endTime = Carbon::createFromFormat('H:i:s', $startTime)
                ->addMinutes($service->duration_minutes)
                ->format('H:i:s');

            $status = $statuses[array_rand($statuses)];

            // Generate unique code: BK-YYYYMMDD-NNN
            $dateKey = str_replace('-', '', $date);
            $bookingCounter[$dateKey] = ($bookingCounter[$dateKey] ?? 0) + 1;
            $code = 'BK-'.$dateKey.'-'.str_pad((string) $bookingCounter[$dateKey], 3, '0', STR_PAD_LEFT);

            $booking = Booking::create([
                'code' => $code,
                'pet_id' => $pet->id,
                'owner_id' => $pet->owner_id,
                'service_id' => $service->id,
                'doctor_id' => $doctor->id,
                'booking_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'price' => $service->price,
                'status' => $status,
                'complaint' => $complaints[array_rand($complaints)],
                'created_by' => $admin->id,
            ]);

            // Buat medical record untuk booking yang sudah done
            if ($status === 'done') {
                MedicalRecord::create([
                    'booking_id' => $booking->id,
                    'pet_id' => $pet->id,
                    'doctor_id' => $doctor->id,
                    'diagnosis' => $diagnoses[array_rand($diagnoses)],
                    'treatment' => $treatments[array_rand($treatments)],
                    'prescription' => random_int(1, 100) <= 60 ? $prescriptions[array_rand($prescriptions)] : null,
                    'weight_at_visit' => $pet->weight,
                    'follow_up_date' => random_int(1, 100) <= 40
                        ? Carbon::parse($date)->addDays(random_int(7, 30))->format('Y-m-d')
                        : null,
                ]);
            }
        }

        // ── 5B. Sample Room Reservations (3) ──────────────────────
        $sampleRoomBookings = Booking::whereIn('status', ['confirmed', 'in_progress'])
            ->take(3)
            ->get();
        foreach ($sampleRoomBookings as $idx => $sampleBooking) {
            $room = $rooms[$idx % $rooms->count()];
            $startAt = Carbon::today()->addDays($idx)->setTime(9 + ($idx * 2), 0);
            Reservation::create([
                'room_id' => $room->id,
                'booking_id' => $sampleBooking->id,
                'start_at' => $startAt,
                'end_at' => $startAt->copy()->addHour(),
                'status' => 'reserved',
                'notes' => 'Sample reservasi ruangan otomatis dari seeder.',
            ]);
        }

        // ── 5C. Sample Vaccination Records (12) ──────────────────
        if (VaccinationRecord::count() === 0) {
            $vaccines = ['Rabies', 'Tricat (FVRCP)', 'DHPPiL', 'Bordetella'];
            $samplePets = Pet::take(12)->get();

            foreach ($samplePets as $idx => $samplePet) {
                $administeredAt = Carbon::today()->subDays(15 + ($idx * 12));
                $doctor = $allDoctors[$idx % $allDoctors->count()];

                VaccinationRecord::create([
                    'pet_id' => $samplePet->id,
                    'doctor_id' => $doctor->id,
                    'medical_record_id' => $samplePet->medicalRecords()->first()?->id,
                    'vaccine_name' => $vaccines[$idx % count($vaccines)],
                    'administered_at' => $administeredAt->format('Y-m-d'),
                    'next_due_date' => $administeredAt->copy()->addYear()->format('Y-m-d'),
                    'batch_number' => 'VAC-2026-'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT),
                    'notes' => 'Vaksinasi berkala tercatat dalam Buku Vaksin Digital.',
                ]);
            }
        }

        // ── 6. Conversations (5 sample) ───────────────────────────
        $conversationSamples = [
            [
                'subject' => 'Konsultasi pasca vaksinasi',
                'owner_body' => 'Halo dok, setelah vaksin kemarin hewan saya agak mengantuk, apakah masih wajar?',
                'staff_body' => 'Halo! Mengantuk ringan 24 jam pertama pasca vaksin masih wajar. Pastikan tetap mau minum dan pantau jika muncul demam tinggi atau muntah.',
            ],
            [
                'subject' => 'Jadwal perawatan gigi',
                'owner_body' => 'Selamat siang dok, apakah perlu puasa sebelum tindakan scaling gigi besok pagi?',
                'staff_body' => 'Selamat siang! Betul, mohon dipuasakan makan 8 jam sebelum jadwal tindakan, air minum tetap boleh diberikan sampai 2 jam sebelumnya.',
            ],
            [
                'subject' => 'Keluhan kulit gatal',
                'owner_body' => 'Dok, salep kulitnya sudah dioles 3 hari dan kemerahannya mulai berkurang. Apa tetap dilanjut sampai hari ke-5?',
                'staff_body' => 'Bagus sekali perkembangannya. Tetap lanjutkan sampai 5 hari penuh ya supaya iritasinya benar-benar tuntas.',
            ],
            [
                'subject' => 'Persiapan sterilisasi',
                'owner_body' => 'Halo dok, saya ingin menanyakan estimasi pemulihan pasca operasi steril untuk kucing betina.',
                'staff_body' => 'Halo! Umumnya pemulihan luka luar membutuhkan 7 sampai 10 hari dengan pemakaian collar pelindung agar jahitan tidak dijilat.',
            ],
            [
                'subject' => 'Kontrol nafsu makan',
                'owner_body' => 'Dok, hari ini nafsu makannya sudah mulai membaik setelah diberi pakan basah hangat.',
                'staff_body' => 'Syukurlah! Lanjutkan pakan lunak dalam porsi kecil tapi sering selama 2 hari ke depan, lalu transisikan kembali ke pakan biasa secara bertahap.',
            ],
        ];

        $owners = Owner::all();
        foreach ($conversationSamples as $idx => $sample) {
            $assignedDoctor = $allDoctors[$idx % $allDoctors->count()];
            $conv = Conversation::create([
                'owner_id' => $owners[$idx % $owners->count()]->id,
                'doctor_id' => $assignedDoctor->id,
                'subject' => $sample['subject'],
                'status' => 'open',
                'last_message_at' => now()->subMinutes(15 * ($idx + 1)),
            ]);

            $conv->messages()->create([
                'sender_type' => 'owner',
                'sender_id' => null,
                'body' => $sample['owner_body'],
            ]);
            $conv->messages()->create([
                'sender_type' => 'staff',
                'sender_id' => $assignedDoctor->id,
                'body' => $sample['staff_body'],
                'read_at' => now()->subMinutes(10 * ($idx + 1)),
            ]);
        }
    }
}
