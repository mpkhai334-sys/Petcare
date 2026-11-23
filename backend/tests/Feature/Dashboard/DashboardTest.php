<?php

namespace Tests\Feature\Dashboard;

use App\Models\Booking;
use App\Models\MedicalRecord;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): self
    {
        $this->app['auth']->forgetGuards();
        $token = $user->createToken('web')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function test_unauthenticated_and_inactive_users_cannot_access_dashboard_endpoints(): void
    {
        $endpoints = [
            '/api/v1/dashboard/summary',
            '/api/v1/dashboard/top-treatments',
            '/api/v1/dashboard/schedule',
            '/api/v1/dashboard/visits-trend',
            '/api/v1/dashboard/species-distribution',
        ];

        foreach ($endpoints as $endpoint) {
            $this->getJson($endpoint)->assertStatus(401);
        }

        $inactiveDoctor = User::factory()->doctor()->inactive()->create();
        foreach ($endpoints as $endpoint) {
            $this->authAs($inactiveDoctor)->getJson($endpoint)->assertStatus(403);
        }
    }

    public function test_dashboard_summary_handles_empty_database_without_errors(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/summary?date=2026-11-23')
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'scope'          => 'clinic',
                    'reference_date' => '2026-11-23',
                    'totals'         => [
                        'total_owners'    => 0,
                        'total_pets'      => 0,
                        'active_doctors'  => 0,
                        'active_rooms'    => 0,
                        'active_services' => 0,
                    ],
                    'bookings'       => [
                        'today'                   => 0,
                        'period_total'            => 0,
                        'current_month'           => 0,
                        'completed_current_month' => 0,
                        'previous_month'          => 0,
                        'month_over_month_growth' => 0.0,
                        'by_status'               => [
                            'pending'     => 0,
                            'confirmed'   => 0,
                            'in_progress' => 0,
                            'done'        => 0,
                            'cancelled'   => 0,
                        ],
                    ],
                    'revenue'        => [
                        'period_completed' => 0.0,
                        'today_completed'  => 0.0,
                    ],
                    'operations'     => [
                        'active_room_reservations' => 0,
                        'medical_records_period'   => 0,
                        'upcoming_follow_ups'      => 0,
                    ],
                ],
            ]);
    }

    public function test_dashboard_summary_returns_clinic_metrics_and_enforces_doctor_scoping(): void
    {
        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor('Bedah Hewan')->create();
        $doctorB = User::factory()->doctor('Dermatologi Hewan')->create();
        User::factory()->doctor()->inactive()->create();

        $room1 = Room::factory()->create(['is_active' => true]);
        Room::factory()->inactive()->create();

        $serviceA = Service::factory()->create(['price' => 250000, 'is_active' => true]);
        $serviceB = Service::factory()->create(['price' => 100000, 'is_active' => true]);
        Service::factory()->inactive()->create();

        $owner1 = Owner::factory()->create();
        $owner2 = Owner::factory()->create();
        $owner3 = Owner::factory()->create();

        $pet1 = Pet::factory()->create(['owner_id' => $owner1->id, 'species' => 'dog']);
        $pet2 = Pet::factory()->create(['owner_id' => $owner2->id, 'species' => 'cat']);
        Pet::factory()->create(['owner_id' => $owner3->id, 'species' => 'other']);

        // Doctor A: 2 bookings in Nov 2026 (1 done on 2026-11-23, 1 pending on 2026-11-20), 1 in Oct 2026
        $doneA = Booking::factory()->create([
            'pet_id'       => $pet1->id,
            'owner_id'     => $owner1->id,
            'service_id'   => $serviceA->id,
            'doctor_id'    => $doctorA->id,
            'booking_date' => '2026-11-23',
            'status'       => 'done',
            'created_by'   => $admin->id,
        ]);
        $pendingA = Booking::factory()->create([
            'pet_id'       => $pet1->id,
            'owner_id'     => $owner1->id,
            'service_id'   => $serviceB->id,
            'doctor_id'    => $doctorA->id,
            'booking_date' => '2026-11-20',
            'status'       => 'pending',
            'created_by'   => $admin->id,
        ]);
        Booking::factory()->create([
            'pet_id'       => $pet1->id,
            'owner_id'     => $owner1->id,
            'service_id'   => $serviceA->id,
            'doctor_id'    => $doctorA->id,
            'booking_date' => '2026-10-15',
            'status'       => 'done',
            'created_by'   => $admin->id,
        ]);

        // Doctor B: 2 bookings in Nov 2026 (1 done, 1 cancelled)
        $doneB = Booking::factory()->create([
            'pet_id'       => $pet2->id,
            'owner_id'     => $owner2->id,
            'service_id'   => $serviceB->id,
            'doctor_id'    => $doctorB->id,
            'booking_date' => '2026-11-23',
            'status'       => 'done',
            'created_by'   => $admin->id,
        ]);
        Booking::factory()->create([
            'pet_id'       => $pet2->id,
            'owner_id'     => $owner2->id,
            'service_id'   => $serviceA->id,
            'doctor_id'    => $doctorB->id,
            'booking_date' => '2026-11-22',
            'status'       => 'cancelled',
            'created_by'   => $admin->id,
        ]);

        // Active room reservations: 1 linked to Doctor A, 1 standalone
        Reservation::factory()->create([
            'room_id'    => $room1->id,
            'booking_id' => $pendingA->id,
            'status'     => 'reserved',
        ]);
        Reservation::factory()->create([
            'room_id'    => $room1->id,
            'booking_id' => null,
            'status'     => 'in_use',
        ]);

        // Medical records in Nov 2026
        $recA = MedicalRecord::factory()->create([
            'booking_id'     => $doneA->id,
            'pet_id'         => $pet1->id,
            'doctor_id'      => $doctorA->id,
            'follow_up_date' => '2026-11-30',
        ]);
        $recA->forceFill(['created_at' => '2026-11-23 10:00:00'])->save();

        $recB = MedicalRecord::factory()->create([
            'booking_id'     => $doneB->id,
            'pet_id'         => $pet2->id,
            'doctor_id'      => $doctorB->id,
            'follow_up_date' => '2026-11-20', // past relative to 2026-11-23
        ]);
        $recB->forceFill(['created_at' => '2026-11-23 11:00:00'])->save();

        // Admin sees clinic-wide summary
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/summary?date=2026-11-23')
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'scope'    => 'clinic',
                    'totals'   => [
                        'total_owners'    => 3,
                        'total_pets'      => 3,
                        'active_doctors'  => 2,
                        'active_rooms'    => 1,
                        'active_services' => 2,
                    ],
                    'bookings' => [
                        'today'                   => 2,
                        'period_total'            => 4,
                        'current_month'           => 4,
                        'completed_current_month' => 2,
                        'previous_month'          => 1,
                        'month_over_month_growth' => 300.0,
                        'by_status'               => [
                            'pending'     => 1,
                            'confirmed'   => 0,
                            'in_progress' => 0,
                            'done'        => 2,
                            'cancelled'   => 1,
                        ],
                    ],
                    'revenue'  => [
                        'period_completed' => 350000.0,
                        'today_completed'  => 350000.0,
                    ],
                    'operations' => [
                        'active_room_reservations' => 2,
                        'medical_records_period'   => 2,
                        'upcoming_follow_ups'      => 1,
                    ],
                ],
            ]);

        // Admin filtering by doctor_id gets doctor_filtered scope
        $this->authAs($admin)
            ->getJson("/api/v1/dashboard/summary?date=2026-11-23&doctor_id={$doctorB->id}")
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'scope'    => 'doctor_filtered',
                    'bookings' => [
                        'period_total' => 2,
                    ],
                    'revenue'  => [
                        'period_completed' => 100000.0,
                    ],
                ],
            ]);

        // Doctor A sees only their own stats even if attempting ?doctor_id=doctorB
        $this->authAs($doctorA)
            ->getJson("/api/v1/dashboard/summary?date=2026-11-23&doctor_id={$doctorB->id}")
            ->assertStatus(200)
            ->assertJson([
                'data' => [
                    'scope'    => 'doctor',
                    'totals'   => [
                        'total_owners'   => 1,
                        'total_pets'     => 1,
                        'active_doctors' => 1,
                    ],
                    'bookings' => [
                        'today'                   => 1,
                        'period_total'            => 2,
                        'previous_month'          => 1,
                        'month_over_month_growth' => 100.0,
                    ],
                    'revenue'  => [
                        'period_completed' => 250000.0,
                        'today_completed'  => 250000.0,
                    ],
                    'operations' => [
                        'active_room_reservations' => 1,
                        'medical_records_period'   => 1,
                        'upcoming_follow_ups'      => 1,
                    ],
                ],
            ]);

        // Invalid date range rejected
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/summary?date_from=2026-11-25&date_to=2026-11-20')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date_to']);
    }

    public function test_top_treatments_ranks_services_calculates_revenue_and_scopes_doctor(): void
    {
        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();

        $vaksin = Service::factory()->create(['name' => 'Vaksinasi', 'category' => 'Preventif', 'price' => 150000]);
        $bedah = Service::factory()->create(['name' => 'Bedah Steril', 'category' => 'Bedah', 'price' => 1000000]);
        $dental = Service::factory()->create(['name' => 'Dental Care', 'category' => 'Dental', 'price' => 400000]);

        // 2 done + 1 pending for Vaksin (Doctor A)
        Booking::factory()->create(['service_id' => $vaksin->id, 'doctor_id' => $doctorA->id, 'booking_date' => '2026-11-10', 'status' => 'done', 'created_by' => $admin->id]);
        Booking::factory()->create(['service_id' => $vaksin->id, 'doctor_id' => $doctorA->id, 'booking_date' => '2026-11-11', 'status' => 'done', 'created_by' => $admin->id]);
        Booking::factory()->create(['service_id' => $vaksin->id, 'doctor_id' => $doctorA->id, 'booking_date' => '2026-11-12', 'status' => 'confirmed', 'created_by' => $admin->id]);

        // 1 done + 2 cancelled for Bedah (Doctor B)
        Booking::factory()->create(['service_id' => $bedah->id, 'doctor_id' => $doctorB->id, 'booking_date' => '2026-11-12', 'status' => 'done', 'created_by' => $admin->id]);
        Booking::factory()->create(['service_id' => $bedah->id, 'doctor_id' => $doctorB->id, 'booking_date' => '2026-11-13', 'status' => 'cancelled', 'created_by' => $admin->id]);
        Booking::factory()->create(['service_id' => $bedah->id, 'doctor_id' => $doctorB->id, 'booking_date' => '2026-11-14', 'status' => 'cancelled', 'created_by' => $admin->id]);

        // 1 pending for Dental (Doctor B)
        Booking::factory()->create(['service_id' => $dental->id, 'doctor_id' => $doctorB->id, 'booking_date' => '2026-11-15', 'status' => 'pending', 'created_by' => $admin->id]);

        // Admin default excludes cancelled -> Vaksin #1 (3 bookings out of 5 = 60%)
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/top-treatments?date_from=2026-11-01&date_to=2026-11-30&limit=2')
            ->assertStatus(200)
            ->assertJsonPath('data.total_bookings', 5)
            ->assertJsonCount(2, 'data.items')
            ->assertJson([
                'data' => [
                    'items' => [
                        [
                            'service_id'        => $vaksin->id,
                            'name'              => 'Vaksinasi',
                            'bookings_count'    => 3,
                            'completed_count'   => 2,
                            'estimated_revenue' => 300000.0,
                            'percentage'        => 60.0,
                        ],
                        [
                            'service_id'        => $bedah->id,
                            'bookings_count'    => 1,
                            'completed_count'   => 1,
                            'estimated_revenue' => 1000000.0,
                            'percentage'        => 20.0,
                        ],
                    ],
                ],
            ]);

        // include_cancelled=1 includes all 7 bookings (Vaksin 3 vs Bedah 3, Bedah wins tie on higher revenue)
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/top-treatments?include_cancelled=1')
            ->assertStatus(200)
            ->assertJsonPath('data.total_bookings', 7)
            ->assertJsonPath('data.items.0.service_id', $bedah->id);

        // Doctor A sees only Vaksinasi
        $this->authAs($doctorA)
            ->getJson('/api/v1/dashboard/top-treatments')
            ->assertStatus(200)
            ->assertJsonPath('data.scope', 'doctor')
            ->assertJsonPath('data.total_bookings', 3)
            ->assertJsonCount(1, 'data.items');
    }

    public function test_dashboard_schedule_returns_staff_and_room_schedules_with_rbac_scoping(): void
    {
        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor('Bedah Hewan')->create(['name' => 'Dr. Andi']);
        $doctorB = User::factory()->doctor('Umum')->create(['name' => 'Dr. Budi']);
        User::factory()->doctor()->inactive()->create(['name' => 'Dr. Nonaktif']);

        $room = Room::factory()->create(['name' => 'Surgical Room', 'type' => 'Bedah']);
        $bookingA = Booking::factory()->create([
            'doctor_id'    => $doctorA->id,
            'booking_date' => '2026-11-23',
            'start_time'   => '09:00:00',
            'end_time'     => '10:00:00',
            'status'       => 'confirmed',
            'created_by'   => $admin->id,
        ]);
        Booking::factory()->create([
            'doctor_id'    => $doctorB->id,
            'booking_date' => '2026-11-23',
            'start_time'   => '10:00:00',
            'end_time'     => '11:00:00',
            'status'       => 'pending',
            'created_by'   => $admin->id,
        ]);

        Reservation::factory()->create([
            'room_id'    => $room->id,
            'booking_id' => $bookingA->id,
            'start_at'   => '2026-11-23 09:00:00',
            'end_at'     => '2026-11-23 10:00:00',
            'status'     => 'reserved',
        ]);
        Reservation::factory()->create([
            'room_id'    => $room->id,
            'booking_id' => null,
            'start_at'   => '2026-11-23 13:00:00',
            'end_at'     => '2026-11-23 14:00:00',
            'status'     => 'in_use',
        ]);
        Reservation::factory()->create([
            'room_id'    => $room->id,
            'booking_id' => null,
            'start_at'   => '2026-11-23 15:00:00',
            'end_at'     => '2026-11-23 16:00:00',
            'status'     => 'cancelled',
        ]);

        // Admin sees both active doctors (not inactive doctor) and 2 active room reservations
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/schedule?date=2026-11-23')
            ->assertStatus(200)
            ->assertJsonPath('data.scope', 'clinic')
            ->assertJsonPath('data.date', '2026-11-23')
            ->assertJsonCount(2, 'data.staff_schedules')
            ->assertJsonCount(2, 'data.room_reservations');

        // Doctor A sees only own schedule and only own booking-linked reservation
        $this->authAs($doctorA)
            ->getJson("/api/v1/dashboard/schedule?date=2026-11-23&doctor_id={$doctorB->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.scope', 'doctor')
            ->assertJsonCount(1, 'data.staff_schedules')
            ->assertJsonPath('data.staff_schedules.0.doctor.id', $doctorA->id)
            ->assertJsonCount(1, 'data.room_reservations');

        // Invalid date rejected
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/schedule?date=23-11-2026')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    public function test_visits_trend_supports_monthly_and_daily_zero_filled_series(): void
    {
        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $service = Service::factory()->create(['price' => 200000]);

        $today = Carbon::today();
        $prevMonth = $today->copy()->startOfMonth()->subMonthNoOverflow();

        Booking::factory()->create([
            'doctor_id'    => $doctorA->id,
            'service_id'   => $service->id,
            'booking_date' => $today->format('Y-m-d'),
            'status'       => 'done',
            'created_by'   => $admin->id,
        ]);
        Booking::factory()->create([
            'doctor_id'    => $doctorB->id,
            'service_id'   => $service->id,
            'booking_date' => $today->copy()->subDays(2)->format('Y-m-d'),
            'status'       => 'cancelled',
            'created_by'   => $admin->id,
        ]);
        Booking::factory()->create([
            'doctor_id'    => $doctorA->id,
            'service_id'   => $service->id,
            'booking_date' => $prevMonth->format('Y-m-10'),
            'status'       => 'done',
            'created_by'   => $admin->id,
        ]);

        // Monthly series (6 months)
        $monthlyRes = $this->authAs($admin)
            ->getJson('/api/v1/dashboard/visits-trend?period=monthly&months=6')
            ->assertStatus(200)
            ->assertJsonPath('data.period', 'monthly')
            ->assertJsonCount(6, 'data.items');

        $monthlyItems = $monthlyRes->json('data.items');
        $currentMonthBucket = collect($monthlyItems)->firstWhere('key', $today->format('Y-m'));
        $prevMonthBucket = collect($monthlyItems)->firstWhere('key', $prevMonth->format('Y-m'));

        $this->assertNotNull($currentMonthBucket);
        $this->assertNotNull($prevMonthBucket);
        $this->assertSame(1, $prevMonthBucket['completed']);
        $this->assertEquals(200000.0, $prevMonthBucket['revenue']);

        // Daily series (7 days) scoped to Doctor A
        $dailyRes = $this->authAs($doctorA)
            ->getJson('/api/v1/dashboard/visits-trend?period=daily&days=7')
            ->assertStatus(200)
            ->assertJsonPath('data.scope', 'doctor')
            ->assertJsonPath('data.period', 'daily')
            ->assertJsonCount(7, 'data.items');

        $dailyItems = $dailyRes->json('data.items');
        $todayBucket = collect($dailyItems)->firstWhere('key', $today->format('Y-m-d'));
        $twoDaysAgoBucket = collect($dailyItems)->firstWhere('key', $today->copy()->subDays(2)->format('Y-m-d'));

        $this->assertSame(1, $todayBucket['completed']);
        $this->assertEquals(200000.0, $todayBucket['revenue']);
        // Doctor B's cancelled booking 2 days ago is excluded for Doctor A
        $this->assertSame(0, $twoDaysAgoBucket['total']);

        // Validation errors
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/visits-trend?period=weekly&months=99')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['period', 'months']);
    }

    public function test_species_distribution_calculates_percentages_and_scopes_doctor(): void
    {
        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();

        // Empty state
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/species-distribution')
            ->assertStatus(200)
            ->assertJsonPath('data.total_pets', 0)
            ->assertJson([
                'data' => [
                    'items' => [
                        ['species' => 'dog', 'count' => 0, 'percentage' => 0.0],
                        ['species' => 'cat', 'count' => 0, 'percentage' => 0.0],
                        ['species' => 'other', 'count' => 0, 'percentage' => 0.0],
                    ],
                ],
            ]);

        $dog1 = Pet::factory()->create(['species' => 'dog']);
        $cat1 = Pet::factory()->create(['species' => 'cat']);
        $cat2 = Pet::factory()->create(['species' => 'cat']);
        Pet::factory()->create(['species' => 'other']);

        // Doctor A has 2 bookings for the SAME dog and 1 booking for cat1
        Booking::factory()->create(['pet_id' => $dog1->id, 'owner_id' => $dog1->owner_id, 'doctor_id' => $doctorA->id, 'created_by' => $admin->id]);
        Booking::factory()->create(['pet_id' => $dog1->id, 'owner_id' => $dog1->owner_id, 'doctor_id' => $doctorA->id, 'created_by' => $admin->id]);
        Booking::factory()->create(['pet_id' => $cat1->id, 'owner_id' => $cat1->owner_id, 'doctor_id' => $doctorA->id, 'created_by' => $admin->id]);
        Booking::factory()->create(['pet_id' => $cat2->id, 'owner_id' => $cat2->owner_id, 'doctor_id' => $doctorB->id, 'created_by' => $admin->id]);

        // Admin sees all 4 clinic pets: 1 dog (25%), 2 cats (50%), 1 other (25%)
        $this->authAs($admin)
            ->getJson('/api/v1/dashboard/species-distribution')
            ->assertStatus(200)
            ->assertJsonPath('data.total_pets', 4)
            ->assertJson([
                'data' => [
                    'items' => [
                        ['species' => 'dog', 'count' => 1, 'percentage' => 25.0],
                        ['species' => 'cat', 'count' => 2, 'percentage' => 50.0],
                        ['species' => 'other', 'count' => 1, 'percentage' => 25.0],
                    ],
                ],
            ]);

        // Doctor A sees only 2 distinct pets (1 dog 50%, 1 cat 50%, 0 other)
        $this->authAs($doctorA)
            ->getJson('/api/v1/dashboard/species-distribution')
            ->assertStatus(200)
            ->assertJsonPath('data.scope', 'doctor')
            ->assertJsonPath('data.total_pets', 2)
            ->assertJson([
                'data' => [
                    'items' => [
                        ['species' => 'dog', 'count' => 1, 'percentage' => 50.0],
                        ['species' => 'cat', 'count' => 1, 'percentage' => 50.0],
                        ['species' => 'other', 'count' => 0, 'percentage' => 0.0],
                    ],
                ],
            ]);
    }
}
