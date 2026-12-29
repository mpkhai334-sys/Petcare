<?php

namespace Tests\Feature\Schedule;

use App\Models\Booking;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): static
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('test')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function nextWeekday(int $isoDayOfWeek): string
    {
        $date = Carbon::today()->addDay();
        while ($date->dayOfWeekIso !== $isoDayOfWeek) {
            $date->addDay();
        }

        return $date->format('Y-m-d');
    }

    public function test_admin_can_manage_multi_shift_weekly_schedules_and_doctor_is_blocked_from_editing(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->withoutSchedules()->create();

        // Doctor cannot create weekly schedule (403)
        $this->authAs($doctor)->postJson("/api/v1/doctors/{$doctor->id}/schedules", [
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
        ])->assertStatus(403);

        // Admin creates morning shift and afternoon shift on Monday (1)
        $morning = $this->authAs($admin)->postJson("/api/v1/doctors/{$doctor->id}/schedules", [
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '12:00',
            'slot_interval_minutes' => 30,
        ])->assertStatus(201);

        $this->authAs($admin)->postJson("/api/v1/doctors/{$doctor->id}/schedules", [
            'day_of_week' => 1,
            'start_time' => '13:00',
            'end_time' => '17:00',
            'slot_interval_minutes' => 30,
        ])->assertStatus(201);

        // Overlapping shift on Monday is rejected (422)
        $this->authAs($admin)->postJson("/api/v1/doctors/{$doctor->id}/schedules", [
            'day_of_week' => 1,
            'start_time' => '11:30',
            'end_time' => '14:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['start_time']);

        // Doctor can read own weekly schedule
        $this->authAs($doctor)->getJson("/api/v1/doctors/{$doctor->id}/schedules")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        // Admin can update and delete a shift
        $shiftId = $morning->json('data.id');
        $this->authAs($admin)->putJson("/api/v1/doctor-schedules/{$shiftId}", [
            'start_time' => '08:30',
            'end_time' => '12:00',
        ])->assertStatus(200)->assertJsonPath('data.start_time', '08:30');

        $this->authAs($admin)->deleteJson("/api/v1/doctor-schedules/{$shiftId}")
            ->assertStatus(200);
    }

    public function test_booking_enforces_doctor_weekly_schedule_and_available_slots(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->withoutSchedules()->create();
        $customer = User::factory()->customer()->create();
        $owner = Owner::factory()->create(['user_id' => $customer->id]);
        $pet = Pet::factory()->create(['owner_id' => $owner->id]);
        $service = Service::factory()->create(['duration_minutes' => 60, 'is_active' => true]);

        // Set doctor schedule ONLY on Monday (1) 09:00-12:00
        $this->authAs($admin)->postJson("/api/v1/doctors/{$doctor->id}/schedules", [
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'slot_interval_minutes' => 30,
        ])->assertStatus(201);

        $nextMonday = $this->nextWeekday(1);
        $nextTuesday = $this->nextWeekday(2);

        // Booking on Tuesday (doctor off) -> 422
        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $nextTuesday,
            'start_time' => '09:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['start_time']);

        // Booking on Monday at 11:30 for 60-min service (ends 12:30 > 12:00) -> 422
        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $nextMonday,
            'start_time' => '11:30',
        ])->assertStatus(422)->assertJsonValidationErrors(['start_time']);

        // Booking on Monday at 09:00 (09:00-10:00) -> 201
        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $nextMonday,
            'start_time' => '09:00',
        ])->assertStatus(201);

        // Portal available slots on Monday for 60-min service:
        // Valid starts inside 09:00-12:00 are 09:00, 09:30, 10:00, 10:30, 11:00
        // 09:00 & 09:30 overlap booked 09:00-10:00 -> unavailable; 10:00, 10:30, 11:00 -> available
        $slotsRes = $this->authAs($customer)
            ->getJson("/api/v1/portal/catalog/doctors/{$doctor->id}/available-slots?date={$nextMonday}&service_id={$service->id}")
            ->assertStatus(200);

        $slots = collect($slotsRes->json('data.slots'));
        $this->assertFalse($slots->firstWhere('start_time', '09:00')['available']);
        $this->assertFalse($slots->firstWhere('start_time', '09:30')['available']);
        $this->assertTrue($slots->firstWhere('start_time', '10:00')['available']);
        $this->assertTrue($slots->firstWhere('start_time', '11:00')['available']);
        $this->assertNull($slots->firstWhere('start_time', '11:30'));

        // Customer blocked from staff available-slots endpoint (403)
        $this->authAs($customer)
            ->getJson("/api/v1/doctors/{$doctor->id}/available-slots?date={$nextMonday}&service_id={$service->id}")
            ->assertStatus(403);
    }

    public function test_doctor_leave_request_requires_admin_approval_and_blocks_approve_on_active_booking(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->withoutSchedules()->create();
        $otherDoctor = User::factory()->doctor()->withoutSchedules()->create();
        $owner = Owner::factory()->create();
        $pet = Pet::factory()->create(['owner_id' => $owner->id]);
        $service = Service::factory()->create(['duration_minutes' => 30, 'is_active' => true]);

        $this->authAs($admin)->postJson("/api/v1/doctors/{$doctor->id}/schedules", [
            'day_of_week' => 3, // Wednesday
            'start_time' => '08:00',
            'end_time' => '17:00',
        ])->assertStatus(201);

        $nextWednesday = $this->nextWeekday(3);

        // Doctor cannot submit leave request for another doctor (403)
        $this->authAs($doctor)->postJson('/api/v1/doctor-schedule-overrides', [
            'doctor_id' => $otherDoctor->id,
            'date' => $nextWednesday,
            'type' => 'off',
            'reason' => 'Coba-coba',
        ])->assertStatus(403);

        // Doctor submits leave request -> pending
        $reqRes = $this->authAs($doctor)->postJson('/api/v1/doctor-schedule-overrides', [
            'date' => $nextWednesday,
            'type' => 'off',
            'reason' => 'Seminar Nasional Dokter Hewan',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'pending');

        $overrideId = $reqRes->json('data.id');

        // Doctor cannot self-approve (403)
        $this->authAs($doctor)->patchJson("/api/v1/doctor-schedule-overrides/{$overrideId}/review", [
            'status' => 'approved',
        ])->assertStatus(403);

        // While still pending, booking on that Wednesday STILL works
        $bookingRes = $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $nextWednesday,
            'start_time' => '10:00',
        ])->assertStatus(201);
        $bookingId = $bookingRes->json('data.id');

        // Admin trying to approve while active booking exists -> 409 Conflict
        $this->authAs($admin)->patchJson("/api/v1/doctor-schedule-overrides/{$overrideId}/review", [
            'status' => 'approved',
            'review_notes' => 'Disetujui',
        ])->assertStatus(409)
            ->assertJsonPath('conflicting_bookings_count', 1);

        // Cancel that booking first, then Admin approves -> 200 approved
        Booking::whereKey($bookingId)->update(['status' => 'cancelled']);

        $this->authAs($admin)->patchJson("/api/v1/doctor-schedule-overrides/{$overrideId}/review", [
            'status' => 'approved',
            'review_notes' => 'Disetujui setelah jadwal pasien dialihkan.',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'approved');

        // Now new booking on that Wednesday is blocked (422)
        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $nextWednesday,
            'start_time' => '10:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['start_time']);

        // Doctor cannot delete already approved override (403/409)
        $this->authAs($doctor)->deleteJson("/api/v1/doctor-schedule-overrides/{$overrideId}")
            ->assertStatus(409);
    }

    public function test_admin_can_set_custom_hours_override_and_reject_doctor_request(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->withoutSchedules()->create();
        $owner = Owner::factory()->create();
        $pet = Pet::factory()->create(['owner_id' => $owner->id]);
        $service = Service::factory()->create(['duration_minutes' => 30, 'is_active' => true]);

        $nextSunday = $this->nextWeekday(7);

        // Admin directly adds custom hours on Sunday (normally off) -> auto-approved
        $this->authAs($admin)->postJson('/api/v1/doctor-schedule-overrides', [
            'doctor_id' => $doctor->id,
            'date' => $nextSunday,
            'type' => 'custom_hours',
            'start_time' => '10:00',
            'end_time' => '13:00',
            'reason' => 'Shift Tambahan Akhir Pekan',
        ])->assertStatus(201)
            ->assertJsonPath('data.status', 'approved');

        // Booking inside custom hours -> 201; outside -> 422
        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $nextSunday,
            'start_time' => '10:30',
        ])->assertStatus(201);

        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $nextSunday,
            'start_time' => '14:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['start_time']);

        // Doctor submits request on next Thursday & Admin rejects it
        $nextThursday = $this->nextWeekday(4);
        $req = $this->authAs($doctor)->postJson('/api/v1/doctor-schedule-overrides', [
            'date' => $nextThursday,
            'type' => 'off',
            'reason' => 'Keperluan pribadi',
        ])->assertStatus(201);

        $this->authAs($admin)->patchJson('/api/v1/doctor-schedule-overrides/'.$req->json('data.id').'/review', [
            'status' => 'rejected',
            'review_notes' => 'Dokter pengganti belum tersedia.',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.review_notes', 'Dokter pengganti belum tersedia.');
    }
}
