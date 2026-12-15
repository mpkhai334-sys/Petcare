<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Conversation;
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

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Users ─────────────────────────────────────────────
        $admin = User::firstOrCreate(
            ['email' => 'admin@petcare.id'],
            [
                'name' => 'Admin PetCare',
                'password' => Hash::make('password'),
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
                'password' => Hash::make('password'),
                'role' => 'doctor',
                'specialization' => $d['specialization'],
                'is_active' => true,
            ],
        ));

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

        $speciesList = ['dog', 'cat', 'other'];
        $genderList = ['male', 'female'];
        $breedDog = ['Labrador', 'Poodle', 'Shih Tzu', 'Beagle', 'Golden Retriever'];
        $breedCat = ['Persian', 'Maine Coon', 'Domestic', 'Siamese', 'Angora'];

        $pets = collect();

        foreach ($ownerData as [$ownerName, $phone]) {
            $owner = Owner::create(['name' => $ownerName, 'phone' => $phone]);

            $count = rand(1, 2);
            for ($i = 0; $i < $count; $i++) {
                $species = $speciesList[array_rand($speciesList)];
                $breed = match ($species) {
                    'dog' => $breedDog[array_rand($breedDog)],
                    'cat' => $breedCat[array_rand($breedCat)],
                    default => null,
                };
                $pets->push(Pet::create([
                    'owner_id' => $owner->id,
                    'name' => fake()->firstName(),
                    'species' => $species,
                    'breed' => $breed,
                    'gender' => $genderList[array_rand($genderList)],
                    'birth_date' => fake()->dateTimeBetween('-8 years', '-1 month')->format('Y-m-d'),
                    'weight' => round(rand(10, 350) / 10, 1),
                ]));
            }
        }

        // ── 5. Bookings (50) ──────────────────────────────────────
        $statuses = ['pending', 'confirmed', 'in_progress', 'done', 'cancelled'];
        $allDoctors = $doctors->values();
        $allPets = $pets->values();

        $bookingCounter = [];

        for ($i = 0; $i < 50; $i++) {
            $pet = $allPets->random();
            $service = $services->random();
            $doctor = $allDoctors->random();
            $date = Carbon::now()->subDays(rand(0, 90))->format('Y-m-d');
            $startHour = rand(8, 16);
            $startTime = sprintf('%02d:00:00', $startHour);
            $endTime = Carbon::createFromFormat('H:i:s', $startTime)
                ->addMinutes($service->duration_minutes)
                ->format('H:i:s');

            $status = $statuses[array_rand($statuses)];

            // Generate unique code: BK-YYYYMMDD-NNN
            $dateKey = str_replace('-', '', $date);
            $bookingCounter[$dateKey] = ($bookingCounter[$dateKey] ?? 0) + 1;
            $code = 'BK-'.$dateKey.'-'.str_pad($bookingCounter[$dateKey], 3, '0', STR_PAD_LEFT);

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
                'complaint' => fake()->sentence(6),
                'created_by' => $admin->id,
            ]);

            // Buat medical record untuk booking yang sudah done
            if ($status === 'done') {
                MedicalRecord::create([
                    'booking_id' => $booking->id,
                    'pet_id' => $pet->id,
                    'doctor_id' => $doctor->id,
                    'diagnosis' => fake()->sentence(8),
                    'treatment' => fake()->sentence(10),
                    'prescription' => fake()->boolean(60) ? fake()->sentence(6) : null,
                    'weight_at_visit' => $pet->weight,
                    'follow_up_date' => fake()->boolean(40)
                        ? Carbon::parse($date)->addDays(rand(7, 30))->format('Y-m-d')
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
        $owners = Owner::all();
        for ($i = 0; $i < 5; $i++) {
            $assignedDoctor = $allDoctors->random();
            $conv = Conversation::create([
                'owner_id' => $owners->random()->id,
                'doctor_id' => $assignedDoctor->id,
                'subject' => fake()->sentence(4),
                'status' => 'open',
                'last_message_at' => now(),
            ]);

            $conv->messages()->create([
                'sender_type' => 'owner',
                'sender_id' => null,
                'body' => fake()->paragraph(),
            ]);
            $conv->messages()->create([
                'sender_type' => 'staff',
                'sender_id' => $assignedDoctor->id,
                'body' => fake()->paragraph(),
                'read_at' => now(),
            ]);
        }
    }
}
