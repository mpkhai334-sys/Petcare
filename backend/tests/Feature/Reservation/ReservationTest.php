<?php

namespace Tests\Feature\Reservation;

use App\Models\Booking;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_unauthenticated_and_inactive_users_cannot_access_reservations(): void
    {
        $this->getJson('/api/v1/reservations')->assertStatus(401);

        $inactiveDoctor = User::factory()->doctor()->inactive()->create();
        $this->authAs($inactiveDoctor)->getJson('/api/v1/reservations')->assertStatus(403);
    }

    public function test_admin_and_doctor_can_list_filter_and_search_reservations(): void
    {
        $doctor = User::factory()->doctor()->create();
        $surgicalRoom = Room::factory()->create(['name' => 'Surgical Room', 'type' => 'Bedah']);
        $dentalRoom = Room::factory()->create(['name' => 'Dental Room', 'type' => 'Dental']);

        $booking = Booking::factory()->create(['code' => 'BK-20261210-001', 'doctor_id' => $doctor->id]);

        $target = Reservation::factory()->create([
            'room_id'    => $surgicalRoom->id,
            'booking_id' => $booking->id,
            'start_at'   => '2026-12-10 09:00:00',
            'end_at'     => '2026-12-10 11:00:00',
            'status'     => 'reserved',
            'notes'      => 'Sterilisasi kucing',
        ]);
        Reservation::factory()->create([
            'room_id'  => $dentalRoom->id,
            'start_at' => '2026-12-11 13:00:00',
            'end_at'   => '2026-12-11 14:00:00',
            'status'   => 'cancelled',
            'notes'    => 'Scaling gigi',
        ]);

        $this->authAs($doctor)
            ->getJson("/api/v1/reservations?room_id={$surgicalRoom->id}&booking_id={$booking->id}&status=reserved&date=2026-12-10&search=BK-20261210")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'booking_id', 'room_id', 'start_at', 'end_at', 'status', 'notes', 'room', 'booking'],
                ],
                'links',
                'meta',
            ])
            ->assertJson([
                'data' => [
                    ['id' => $target->id, 'status' => 'reserved'],
                ],
            ]);
    }

    public function test_availability_endpoint_supports_slot_check_and_daily_timeline(): void
    {
        $doctor = User::factory()->doctor()->create();
        $activeRoom = Room::factory()->create(['name' => 'Surgical Room', 'is_active' => true]);
        $inactiveRoom = Room::factory()->inactive()->create(['name' => 'Maintenance Room']);

        $existing = Reservation::factory()->create([
            'room_id'  => $activeRoom->id,
            'start_at' => '2026-12-10 09:00:00',
            'end_at'   => '2026-12-10 11:00:00',
            'status'   => 'reserved',
        ]);
        Reservation::factory()->create([
            'room_id'  => $activeRoom->id,
            'start_at' => '2026-12-10 13:00:00',
            'end_at'   => '2026-12-10 14:00:00',
            'status'   => 'cancelled',
        ]);

        // Overlapping slot returns available=false with conflict
        $this->authAs($doctor)
            ->getJson("/api/v1/reservations/availability?room_id={$activeRoom->id}&start_at=2026-12-10%2010:00:00&end_at=2026-12-10%2012:00:00")
            ->assertStatus(200)
            ->assertJson(['available' => false])
            ->assertJsonCount(1, 'conflicts');

        // Back-to-back slot returns available=true
        $this->authAs($doctor)
            ->getJson("/api/v1/reservations/availability?room_id={$activeRoom->id}&start_at=2026-12-10%2011:00:00&end_at=2026-12-10%2012:00:00")
            ->assertStatus(200)
            ->assertJson(['available' => true])
            ->assertJsonCount(0, 'conflicts');

        // exclude_id ignores self when rescheduling
        $this->authAs($doctor)
            ->getJson("/api/v1/reservations/availability?room_id={$activeRoom->id}&start_at=2026-12-10%2009:30:00&end_at=2026-12-10%2011:30:00&exclude_id={$existing->id}")
            ->assertStatus(200)
            ->assertJson(['available' => true]);

        // Inactive room returns available=false
        $this->authAs($doctor)
            ->getJson("/api/v1/reservations/availability?room_id={$inactiveRoom->id}&start_at=2026-12-10%2011:00:00&end_at=2026-12-10%2012:00:00")
            ->assertStatus(200)
            ->assertJson(['available' => false]);

        // Daily timeline mode returns only active rooms and active slots
        $this->authAs($doctor)
            ->getJson('/api/v1/reservations/availability?date=2026-12-10')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.slots')
            ->assertJson([
                'date' => '2026-12-10',
                'data' => [
                    [
                        'room'  => ['id' => $activeRoom->id],
                        'slots' => [['id' => $existing->id]],
                    ],
                ],
            ]);
    }

    public function test_can_create_standalone_and_booking_linked_reservation_and_reject_conflicts(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();
        $room = Room::factory()->create(['is_active' => true]);
        $booking = Booking::factory()->create(['doctor_id' => $doctor->id, 'status' => 'confirmed']);

        // Standalone clinic reservation (admin only)
        $this->authAs($admin)->postJson('/api/v1/reservations', [
            'room_id'  => $room->id,
            'start_at' => '2026-12-12 09:00:00',
            'end_at'   => '2026-12-12 10:30:00',
            'notes'    => 'Sterilisasi alat & ruangan',
        ])
            ->assertStatus(201)
            ->assertJson([
                'data' => [
                    'room_id'    => $room->id,
                    'booking_id' => null,
                    'status'     => 'reserved',
                ],
            ]);

        // Exact back-to-back booking-linked reservation succeeds for doctor
        $this->authAs($doctor)->postJson('/api/v1/reservations', [
            'room_id'    => $room->id,
            'booking_id' => $booking->id,
            'start_at'   => '2026-12-12 10:30:00',
            'end_at'     => '2026-12-12 12:00:00',
        ])
            ->assertStatus(201)
            ->assertJson([
                'data' => [
                    'booking_id' => $booking->id,
                    'status'     => 'reserved',
                ],
            ]);

        // Overlapping time fails with 422
        $this->authAs($admin)->postJson('/api/v1/reservations', [
            'room_id'  => $room->id,
            'start_at' => '2026-12-12 10:00:00',
            'end_at'   => '2026-12-12 11:00:00',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['start_at']);

        // Duplicate active reservation for same booking fails with 422
        $this->authAs($doctor)->postJson('/api/v1/reservations', [
            'room_id'    => $room->id,
            'booking_id' => $booking->id,
            'start_at'   => '2026-12-12 14:00:00',
            'end_at'     => '2026-12-12 15:00:00',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking_id']);
    }

    public function test_allows_booking_over_cancelled_or_finished_slot_and_rejects_inactive_room_or_cancelled_booking(): void
    {
        $admin = User::factory()->admin()->create();
        $activeRoom = Room::factory()->create(['is_active' => true]);
        $inactiveRoom = Room::factory()->inactive()->create();
        $cancelledBooking = Booking::factory()->create(['status' => 'cancelled']);

        Reservation::factory()->create([
            'room_id'  => $activeRoom->id,
            'start_at' => '2026-12-13 09:00:00',
            'end_at'   => '2026-12-13 11:00:00',
            'status'   => 'cancelled',
        ]);
        Reservation::factory()->create([
            'room_id'  => $activeRoom->id,
            'start_at' => '2026-12-13 13:00:00',
            'end_at'   => '2026-12-13 14:00:00',
            'status'   => 'finished',
        ]);

        // Allowed over cancelled and finished reservations
        $this->authAs($admin)->postJson('/api/v1/reservations', [
            'room_id'  => $activeRoom->id,
            'start_at' => '2026-12-13 09:30:00',
            'end_at'   => '2026-12-13 10:30:00',
        ])->assertStatus(201);

        $this->authAs($admin)->postJson('/api/v1/reservations', [
            'room_id'  => $activeRoom->id,
            'start_at' => '2026-12-13 13:00:00',
            'end_at'   => '2026-12-13 14:00:00',
        ])->assertStatus(201);

        // Inactive room rejected
        $this->authAs($admin)->postJson('/api/v1/reservations', [
            'room_id'  => $inactiveRoom->id,
            'start_at' => '2026-12-13 15:00:00',
            'end_at'   => '2026-12-13 16:00:00',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['room_id']);

        // Cancelled booking rejected
        $this->authAs($admin)->postJson('/api/v1/reservations', [
            'room_id'    => $activeRoom->id,
            'booking_id' => $cancelledBooking->id,
            'start_at'   => '2026-12-13 15:00:00',
            'end_at'     => '2026-12-13 16:00:00',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking_id']);
    }

    public function test_doctor_cannot_create_update_or_transition_reservation_for_another_doctors_booking(): void
    {
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();

        $bookingDoctorA = Booking::factory()->create(['doctor_id' => $doctorA->id, 'status' => 'confirmed']);
        $reservationA = Reservation::factory()->create([
            'room_id'    => $room->id,
            'booking_id' => $bookingDoctorA->id,
            'start_at'   => '2026-12-14 09:00:00',
            'end_at'     => '2026-12-14 10:00:00',
            'status'     => 'reserved',
        ]);

        // Doctor B forbidden on Doctor A's booking
        $otherBooking = Booking::factory()->create(['doctor_id' => $doctorA->id, 'status' => 'confirmed']);
        $this->authAs($doctorB)->postJson('/api/v1/reservations', [
            'room_id'    => $room->id,
            'booking_id' => $otherBooking->id,
            'start_at'   => '2026-12-14 11:00:00',
            'end_at'     => '2026-12-14 12:00:00',
        ])->assertStatus(403);

        $this->authAs($doctorB)->patchJson("/api/v1/reservations/{$reservationA->id}", [
            'notes' => 'Diubah dokter lain',
        ])->assertStatus(403);

        $this->authAs($doctorB)->patchJson("/api/v1/reservations/{$reservationA->id}/status", [
            'status' => 'in_use',
        ])->assertStatus(403);

        // Admin allowed
        $this->authAs($admin)->patchJson("/api/v1/reservations/{$reservationA->id}", [
            'notes' => 'Diubah oleh admin',
        ])->assertStatus(200);
    }

    public function test_update_reservation_validates_self_overlap_other_conflict_partial_time_and_terminal_status(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();

        $first = Reservation::factory()->create([
            'room_id'  => $room->id,
            'start_at' => '2026-12-15 09:00:00',
            'end_at'   => '2026-12-15 11:00:00',
            'status'   => 'reserved',
        ]);
        Reservation::factory()->create([
            'room_id'  => $room->id,
            'start_at' => '2026-12-15 13:00:00',
            'end_at'   => '2026-12-15 14:00:00',
            'status'   => 'in_use',
        ]);
        $finished = Reservation::factory()->create([
            'room_id'  => $room->id,
            'start_at' => '2026-12-15 15:00:00',
            'end_at'   => '2026-12-15 16:00:00',
            'status'   => 'finished',
        ]);

        // Reschedule overlapping own previous window succeeds without self-conflict; direct status ignored
        $this->authAs($admin)->patchJson("/api/v1/reservations/{$first->id}", [
            'start_at' => '2026-12-15 09:30:00',
            'end_at'   => '2026-12-15 11:30:00',
            'status'   => 'finished',
        ])
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id'     => $first->id,
                    'status' => 'reserved',
                ],
            ]);

        // Reschedule colliding with second reservation fails 422
        $this->authAs($admin)->patchJson("/api/v1/reservations/{$first->id}", [
            'start_at' => '2026-12-15 12:30:00',
            'end_at'   => '2026-12-15 13:30:00',
        ])->assertStatus(422);

        // Partial update making start_at >= existing end_at fails 422
        $this->authAs($admin)->patchJson("/api/v1/reservations/{$first->id}", [
            'start_at' => '2026-12-15 12:00:00',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['end_at']);

        // Cannot edit finished reservation
        $this->authAs($admin)->patchJson("/api/v1/reservations/{$finished->id}", [
            'notes' => 'Tidak boleh berubah',
        ])->assertStatus(422);
    }

    public function test_reservation_status_transitions_follow_state_machine(): void
    {
        $doctor = User::factory()->doctor()->create();
        $room = Room::factory()->create();
        $booking1 = Booking::factory()->create(['doctor_id' => $doctor->id, 'status' => 'confirmed']);
        $booking2 = Booking::factory()->create(['doctor_id' => $doctor->id, 'status' => 'confirmed']);
        $res1 = Reservation::factory()->create(['room_id' => $room->id, 'booking_id' => $booking1->id, 'status' => 'reserved']);
        $res2 = Reservation::factory()->create(['room_id' => $room->id, 'booking_id' => $booking2->id, 'status' => 'reserved']);

        // Invalid direct jump reserved -> finished
        $this->authAs($doctor)->patchJson("/api/v1/reservations/{$res1->id}/status", [
            'status' => 'finished',
        ])->assertStatus(422);

        // Valid: reserved -> in_use -> finished
        $this->authAs($doctor)->patchJson("/api/v1/reservations/{$res1->id}/status", [
            'status' => 'in_use',
        ])->assertStatus(200)->assertJson(['data' => ['status' => 'in_use']]);

        $this->authAs($doctor)->patchJson("/api/v1/reservations/{$res1->id}/status", [
            'status' => 'finished',
        ])->assertStatus(200)->assertJson(['data' => ['status' => 'finished']]);

        // Terminal state cannot transition again
        $this->authAs($doctor)->patchJson("/api/v1/reservations/{$res1->id}/status", [
            'status' => 'in_use',
        ])->assertStatus(422);

        // Valid: reserved -> cancelled, and terminal cancelled cannot revert
        $this->authAs($doctor)->patchJson("/api/v1/reservations/{$res2->id}/status", [
            'status' => 'cancelled',
        ])->assertStatus(200)->assertJson(['data' => ['status' => 'cancelled']]);

        $this->authAs($doctor)->patchJson("/api/v1/reservations/{$res2->id}/status", [
            'status' => 'reserved',
        ])->assertStatus(422);
    }

    public function test_reservation_delete_rbac_and_status_guards(): void
    {
        $doctor = User::factory()->doctor()->create();
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create();

        $reserved = Reservation::factory()->create(['room_id' => $room->id, 'status' => 'reserved']);
        $cancelled = Reservation::factory()->create(['room_id' => $room->id, 'status' => 'cancelled']);
        $inUse = Reservation::factory()->create(['room_id' => $room->id, 'status' => 'in_use']);
        $finished = Reservation::factory()->create(['room_id' => $room->id, 'status' => 'finished']);

        // Doctor cannot delete
        $this->authAs($doctor)->deleteJson("/api/v1/reservations/{$reserved->id}")
            ->assertStatus(403);

        // Admin can delete reserved and cancelled
        $this->authAs($admin)->deleteJson("/api/v1/reservations/{$reserved->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('reservations', ['id' => $reserved->id]);

        $this->authAs($admin)->deleteJson("/api/v1/reservations/{$cancelled->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('reservations', ['id' => $cancelled->id]);

        // Admin gets 409 on in_use and finished
        $this->authAs($admin)->deleteJson("/api/v1/reservations/{$inUse->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('reservations', ['id' => $inUse->id]);

        $this->authAs($admin)->deleteJson("/api/v1/reservations/{$finished->id}")
            ->assertStatus(409);
        $this->assertDatabaseHas('reservations', ['id' => $finished->id]);
    }
}
