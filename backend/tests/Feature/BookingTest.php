<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $doctor;
    private User $otherDoctor;
    private Pet $pet;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->doctor = User::factory()->doctor('Bedah Hewan')->create();
        $this->otherDoctor = User::factory()->doctor('Gigi & Mulut Hewan')->create();

        $owner = Owner::factory()->create();
        $this->pet = Pet::factory()->create(['owner_id' => $owner->id]);

        $this->service = Service::factory()->create([
            'duration_minutes' => 60,
            'price'            => 150000,
        ]);
    }

    public function test_admin_can_create_booking_successfully(): void
    {
        $token = $this->admin->createToken('web')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'pet_id'       => $this->pet->id,
                'service_id'   => $this->service->id,
                'doctor_id'    => $this->doctor->id,
                'booking_date' => '2026-12-01',
                'start_time'   => '10:00',
                'complaint'    => 'Kucing batuk dan lemas sejak kemarin',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.start_time', '10:00:00')
            ->assertJsonPath('data.end_time', '11:00:00')
            ->assertJsonPath('data.pet.id', $this->pet->id)
            ->assertJsonPath('data.owner.id', $this->pet->owner_id)
            ->assertJsonPath('data.doctor.id', $this->doctor->id);

        $this->assertDatabaseHas('bookings', [
            'pet_id'     => $this->pet->id,
            'owner_id'   => $this->pet->owner_id,
            'doctor_id'  => $this->doctor->id,
            'start_time' => '10:00:00',
            'end_time'   => '11:00:00',
            'status'     => 'pending',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_booking_creation_fails_when_doctor_has_schedule_conflict(): void
    {
        // Existing booking 10:00 - 11:00
        Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '10:00:00',
            'end_time'     => '11:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        $token = $this->admin->createToken('web')->plainTextToken;

        // Attempt overlapping booking at 10:30 (service is 60 min -> 10:30 - 11:30)
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'pet_id'       => $this->pet->id,
                'service_id'   => $this->service->id,
                'doctor_id'    => $this->doctor->id,
                'booking_date' => '2026-12-01',
                'start_time'   => '10:30',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['start_time']);
    }

    public function test_booking_succeeds_for_different_doctor_at_same_time(): void
    {
        // Existing booking for Doctor A
        Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '10:00:00',
            'end_time'     => '11:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        $token = $this->admin->createToken('web')->plainTextToken;

        // Booking for Doctor B at exact same time slot
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'pet_id'       => $this->pet->id,
                'service_id'   => $this->service->id,
                'doctor_id'    => $this->otherDoctor->id,
                'booking_date' => '2026-12-01',
                'start_time'   => '10:00',
            ]);

        $response->assertStatus(201);
    }

    public function test_booking_succeeds_if_conflicting_slot_was_cancelled(): void
    {
        // Cancelled booking 10:00 - 11:00
        Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '10:00:00',
            'end_time'     => '11:00:00',
            'status'       => 'cancelled',
            'created_by'   => $this->admin->id,
        ]);

        $token = $this->admin->createToken('web')->plainTextToken;

        // New booking at same time should pass because previous one is cancelled
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'pet_id'       => $this->pet->id,
                'service_id'   => $this->service->id,
                'doctor_id'    => $this->doctor->id,
                'booking_date' => '2026-12-01',
                'start_time'   => '10:00',
            ]);

        $response->assertStatus(201);
    }

    public function test_doctor_can_only_view_their_own_bookings_in_index(): void
    {
        // Booking for this->doctor
        Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '09:00:00',
            'end_time'     => '10:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        // Booking for this->otherDoctor
        Booking::create([
            'code'         => 'BK-20261201-002',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->otherDoctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '11:00:00',
            'end_time'     => '12:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        $doctorToken = $this->doctor->createToken('web')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $doctorToken)
            ->getJson('/api/v1/bookings');

        $response->assertStatus(200);
        $data = $response->json('data');

        $this->assertCount(1, $data);
        $this->assertEquals($this->doctor->id, $data[0]['doctor']['id']);
    }

    public function test_admin_can_view_all_bookings_in_index(): void
    {
        Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '09:00:00',
            'end_time'     => '10:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        Booking::create([
            'code'         => 'BK-20261201-002',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->otherDoctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '11:00:00',
            'end_time'     => '12:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        $adminToken = $this->admin->createToken('web')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->getJson('/api/v1/bookings');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    public function test_doctor_cannot_view_another_doctor_booking_detail(): void
    {
        $otherBooking = Booking::create([
            'code'         => 'BK-20261201-002',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->otherDoctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '11:00:00',
            'end_time'     => '12:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        $doctorToken = $this->doctor->createToken('web')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $doctorToken)
            ->getJson('/api/v1/bookings/' . $otherBooking->id);

        $response->assertStatus(403);
    }

    public function test_valid_status_transition_lifecycle(): void
    {
        $booking = Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '09:00:00',
            'end_time'     => '10:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        $adminToken = $this->admin->createToken('web')->plainTextToken;
        $doctorToken = $this->doctor->createToken('web')->plainTextToken;

        // 1. pending -> confirmed (by Admin)
        $res1 = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson('/api/v1/bookings/' . $booking->id . '/status', ['status' => 'confirmed']);
        $res1->assertStatus(200)->assertJsonPath('data.status', 'confirmed');

        // Reset auth guard cache between different user tokens in same test
        $this->app['auth']->forgetGuards();

        // 2. confirmed -> in_progress (by Doctor)
        $res2 = $this->withHeader('Authorization', 'Bearer ' . $doctorToken)
            ->patchJson('/api/v1/bookings/' . $booking->id . '/status', ['status' => 'in_progress']);
        $res2->assertStatus(200)->assertJsonPath('data.status', 'in_progress');

        // 3. in_progress -> done (by Doctor)
        $res3 = $this->withHeader('Authorization', 'Bearer ' . $doctorToken)
            ->patchJson('/api/v1/bookings/' . $booking->id . '/status', ['status' => 'done']);
        $res3->assertStatus(200)->assertJsonPath('data.status', 'done');
    }

    public function test_illegal_status_transition_is_rejected(): void
    {
        $booking = Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '09:00:00',
            'end_time'     => '10:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        $doctorToken = $this->doctor->createToken('web')->plainTextToken;

        // Direct skip from pending to done is forbidden by state machine
        $response = $this->withHeader('Authorization', 'Bearer ' . $doctorToken)
            ->patchJson('/api/v1/bookings/' . $booking->id . '/status', ['status' => 'done']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_only_doctor_can_complete_examination(): void
    {
        $booking = Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '09:00:00',
            'end_time'     => '10:00:00',
            'status'       => 'in_progress',
            'created_by'   => $this->admin->id,
        ]);

        $adminToken = $this->admin->createToken('web')->plainTextToken;

        // Admin cannot finish medical examination
        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson('/api/v1/bookings/' . $booking->id . '/status', ['status' => 'done']);

        $response->assertStatus(403);
    }

    public function test_booking_can_be_cancelled(): void
    {
        $booking = Booking::create([
            'code'         => 'BK-20261201-001',
            'pet_id'       => $this->pet->id,
            'owner_id'     => $this->pet->owner_id,
            'service_id'   => $this->service->id,
            'doctor_id'    => $this->doctor->id,
            'booking_date' => '2026-12-01',
            'start_time'   => '09:00:00',
            'end_time'     => '10:00:00',
            'status'       => 'pending',
            'created_by'   => $this->admin->id,
        ]);

        $adminToken = $this->admin->createToken('web')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->deleteJson('/api/v1/bookings/' . $booking->id);

        $response->assertStatus(200);
        $this->assertEquals('cancelled', $booking->fresh()->status);
    }
}
