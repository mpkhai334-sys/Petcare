<?php

namespace Tests\Feature\MedicalRecord;

use App\Models\Booking;
use App\Models\MedicalRecord;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MedicalRecordTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_unauthenticated_and_inactive_users_cannot_access_medical_records(): void
    {
        $this->getJson('/api/v1/medical-records')->assertStatus(401);

        $inactiveAdmin = User::factory()->admin()->inactive()->create();
        $this->authAs($inactiveAdmin)->getJson('/api/v1/medical-records')->assertStatus(403);
    }

    public function test_admin_and_doctor_can_list_filter_show_and_view_pet_history(): void
    {
        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create(['name' => 'Dr. Andi Pratama']);
        $doctorB = User::factory()->doctor()->create(['name' => 'Dr. Sari Dewi']);

        $owner = Owner::factory()->create();
        $pet = Pet::factory()->create(['owner_id' => $owner->id, 'name' => 'Milo']);
        $otherPet = Pet::factory()->create(['name' => 'Oreo']);

        $booking = Booking::factory()->create([
            'code'      => 'BK-20261201-010',
            'pet_id'    => $pet->id,
            'owner_id'  => $owner->id,
            'doctor_id' => $doctorA->id,
            'status'    => 'done',
        ]);

        $record = MedicalRecord::factory()->create([
            'booking_id'     => $booking->id,
            'pet_id'         => $pet->id,
            'doctor_id'      => $doctorA->id,
            'diagnosis'      => 'Infeksi telinga luar (otitis)',
            'treatment'      => 'Pembersihan kanal telinga dan tetes antibiotik',
            'follow_up_date' => now()->addDays(7)->format('Y-m-d'),
        ]);

        MedicalRecord::factory()->create([
            'pet_id'         => $otherPet->id,
            'doctor_id'      => $doctorB->id,
            'diagnosis'      => 'Kontrol rutin sehat',
            'follow_up_date' => null,
        ]);

        // Admin can filter & search (including date_from / date_to)
        $today = now()->format('Y-m-d');
        $this->authAs($admin)
            ->getJson("/api/v1/medical-records?pet_id={$pet->id}&owner_id={$owner->id}&doctor_id={$doctorA->id}&booking_id={$booking->id}&has_follow_up=1&date_from={$today}&date_to={$today}&search=otitis")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id', 'booking_id', 'pet_id', 'doctor_id',
                        'diagnosis', 'treatment', 'prescription',
                        'weight_at_visit', 'follow_up_date', 'attachments',
                        'pet', 'doctor', 'booking',
                    ],
                ],
                'links',
                'meta',
            ])
            ->assertJson([
                'data' => [
                    ['id' => $record->id, 'pet_id' => $pet->id],
                ],
            ]);

        // Show detail
        $this->authAs($admin)->getJson("/api/v1/medical-records/{$record->id}")
            ->assertStatus(200)
            ->assertJson(['data' => ['id' => $record->id]]);

        // Per-pet history
        $this->authAs($doctorB)->getJson("/api/v1/pets/{$pet->id}/medical-records")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJson(['data' => [['id' => $record->id]]]);
    }

    public function test_admin_cannot_create_or_update_medical_records(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create(['status' => 'in_progress']);
        $record = MedicalRecord::factory()->create();

        $this->authAs($admin)->postJson('/api/v1/medical-records', [
            'booking_id' => $booking->id,
            'diagnosis'  => 'Flu kucing',
            'treatment'  => 'Nebulizer',
        ])->assertStatus(403);

        $this->authAs($admin)->putJson("/api/v1/medical-records/{$record->id}", [
            'diagnosis' => 'Ubah paksa',
        ])->assertStatus(403);

        $this->authAs($admin)->patchJson("/api/v1/medical-records/{$record->id}", [
            'diagnosis' => 'Ubah paksa',
        ])->assertStatus(403);
    }

    public function test_doctor_can_create_emr_with_attachment_weight_sync_and_booking_completion(): void
    {
        Storage::fake('local');

        $doctor = User::factory()->doctor()->create();
        $pet = Pet::factory()->create(['weight' => 4.00]);
        $room = Room::factory()->create();

        $booking = Booking::factory()->create([
            'pet_id'    => $pet->id,
            'owner_id'  => $pet->owner_id,
            'doctor_id' => $doctor->id,
            'status'    => 'in_progress',
        ]);

        $reservation = Reservation::factory()->create([
            'booking_id' => $booking->id,
            'room_id'    => $room->id,
            'status'     => 'in_use',
        ]);

        $file = UploadedFile::fake()->create('hasil-lab.pdf', 120, 'application/pdf');

        $response = $this->authAs($doctor)
            ->withHeader('Accept', 'application/json')
            ->post('/api/v1/medical-records', [
                'booking_id'       => $booking->id,
                'diagnosis'        => 'Gastritis akut',
                'treatment'        => 'Terapi cairan infus dan antasida',
                'prescription'     => 'Sucralfate 2x sehari',
                'weight_at_visit'  => 4.65,
                'follow_up_date'   => now()->addDays(5)->format('Y-m-d'),
                'attachment_files' => [$file],
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Rekam medis berhasil disimpan.',
                'data'    => [
                    'booking_id'      => $booking->id,
                    'pet_id'          => $pet->id,
                    'doctor_id'       => $doctor->id,
                    'weight_at_visit' => 4.65,
                    'booking'         => ['status' => 'done'],
                ],
            ]);

        // Weight synced to pets table
        $this->assertEquals(4.65, (float) $pet->fresh()->weight);

        // Booking and linked reservation completed automatically
        $this->assertSame('done', $booking->fresh()->status);
        $this->assertSame('finished', $reservation->fresh()->status);

        // Attachment stored on private local disk and protected endpoint URL returned
        $storedRecord = MedicalRecord::firstOrFail();
        $storedPath = $storedRecord->attachments[0];
        Storage::disk('local')->assertExists($storedPath);
        $this->assertStringEndsWith(
            '/api/v1/medical-records/' . $storedRecord->id . '/attachments/0',
            (string) $response->json('data.attachments.0')
        );
    }

    public function test_complete_booking_false_keeps_booking_in_progress(): void
    {
        $doctor = User::factory()->doctor()->create();
        $room = Room::factory()->create();
        $booking = Booking::factory()->create([
            'doctor_id' => $doctor->id,
            'status'    => 'in_progress',
        ]);
        $reservation = Reservation::factory()->create([
            'booking_id' => $booking->id,
            'room_id'    => $room->id,
            'status'     => 'in_use',
        ]);

        $this->authAs($doctor)->postJson('/api/v1/medical-records', [
            'booking_id'       => $booking->id,
            'diagnosis'        => 'Observasi pasca operasi',
            'treatment'        => 'Pemantauan tanda vital',
            'complete_booking' => false,
        ])
            ->assertStatus(201)
            ->assertJson(['data' => ['booking' => ['status' => 'in_progress']]]);

        $this->assertSame('in_progress', $booking->fresh()->status);
        $this->assertSame('in_use', $reservation->fresh()->status);
    }

    public function test_emr_creation_guards_and_validation(): void
    {
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();

        // Another doctor's booking -> 403
        $bookingDoctorA = Booking::factory()->create(['doctor_id' => $doctorA->id, 'status' => 'in_progress']);
        $this->authAs($doctorB)->postJson('/api/v1/medical-records', [
            'booking_id' => $bookingDoctorA->id,
            'diagnosis'  => 'Diagnosa',
            'treatment'  => 'Tindakan',
        ])->assertStatus(403);

        // Booking with pending / confirmed / cancelled status -> 422
        foreach (['pending', 'confirmed', 'cancelled'] as $invalidStatus) {
            $invalidBooking = Booking::factory()->create([
                'doctor_id' => $doctorA->id,
                'status'    => $invalidStatus,
            ]);

            $this->authAs($doctorA)->postJson('/api/v1/medical-records', [
                'booking_id' => $invalidBooking->id,
                'diagnosis'  => 'Diagnosa',
                'treatment'  => 'Tindakan',
            ])
                ->assertStatus(422)
                ->assertJsonValidationErrors(['booking_id']);
        }

        // Duplicate EMR for same booking -> 422
        $doneBooking = Booking::factory()->create(['doctor_id' => $doctorA->id, 'status' => 'done']);
        MedicalRecord::factory()->create([
            'booking_id' => $doneBooking->id,
            'pet_id'     => $doneBooking->pet_id,
            'doctor_id'  => $doctorA->id,
        ]);

        $this->authAs($doctorA)->postJson('/api/v1/medical-records', [
            'booking_id' => $doneBooking->id,
            'diagnosis'  => 'Duplikat',
            'treatment'  => 'Duplikat',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking_id']);

        // Past follow_up_date -> 422 (and arbitrary attachments on create are ignored)
        $freshBooking = Booking::factory()->create(['doctor_id' => $doctorA->id, 'status' => 'in_progress']);
        $this->authAs($doctorA)->postJson('/api/v1/medical-records', [
            'booking_id'     => $freshBooking->id,
            'diagnosis'      => 'Diagnosa',
            'treatment'      => 'Tindakan',
            'follow_up_date' => now()->subDay()->format('Y-m-d'),
            'attachments'    => ['../../etc/passwd'],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['follow_up_date']);
    }

    public function test_only_author_doctor_can_update_emr_and_identifiers_stay_immutable(): void
    {
        $authorDoctor = User::factory()->doctor()->create();
        $otherDoctor = User::factory()->doctor()->create();
        $pet = Pet::factory()->create(['weight' => 5.00]);
        $otherPet = Pet::factory()->create();
        $booking = Booking::factory()->create([
            'pet_id'    => $pet->id,
            'owner_id'  => $pet->owner_id,
            'doctor_id' => $authorDoctor->id,
            'status'    => 'done',
        ]);

        $record = MedicalRecord::factory()->create([
            'booking_id'      => $booking->id,
            'pet_id'          => $pet->id,
            'doctor_id'       => $authorDoctor->id,
            'diagnosis'       => 'Diagnosa awal',
            'weight_at_visit' => 5.00,
        ]);

        // Another doctor cannot update
        $this->authAs($otherDoctor)->patchJson("/api/v1/medical-records/{$record->id}", [
            'diagnosis' => 'Diubah dokter lain',
        ])->assertStatus(403);

        // Author doctor can update clinical fields; pet weight syncs; immutable IDs ignored
        $this->authAs($authorDoctor)->patchJson("/api/v1/medical-records/{$record->id}", [
            'diagnosis'       => 'Diagnosa diperbarui',
            'weight_at_visit' => 5.40,
            'pet_id'          => $otherPet->id,
            'doctor_id'       => $otherDoctor->id,
        ])
            ->assertStatus(200)
            ->assertJson([
                'message' => 'Rekam medis berhasil diperbarui.',
                'data'    => [
                    'diagnosis'       => 'Diagnosa diperbarui',
                    'weight_at_visit' => 5.4,
                    'pet_id'          => $pet->id,
                    'doctor_id'       => $authorDoctor->id,
                ],
            ]);

        $this->assertEquals(5.40, (float) $pet->fresh()->weight);
    }
}
