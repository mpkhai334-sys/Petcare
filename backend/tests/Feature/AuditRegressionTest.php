<?php

namespace Tests\Feature;

use App\Events\ConversationUpdated;
use App\Events\MessageSent;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\MedicalRecord;
use App\Models\Message;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function authAs(User $user): static
    {
        $token = $user->createToken('test')->plainTextToken;

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_non_canonical_booking_date_format_cannot_bypass_doctor_conflict(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();
        $service = Service::factory()->create(['duration_minutes' => 60, 'is_active' => true]);
        $pet1 = Pet::factory()->create();
        $pet2 = Pet::factory()->create();
        $futureDate = now()->addDays(3)->format('Y-m-d');
        $nonCanonicalDate = now()->addDays(3)->format('d-m-Y');

        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet1->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $futureDate,
            'start_time' => '10:00',
        ])->assertStatus(201);

        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet2->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $nonCanonicalDate,
            'start_time' => '10:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['booking_date']);
    }

    public function test_same_pet_cannot_be_double_booked_with_two_doctors_at_same_time(): void
    {
        $admin = User::factory()->admin()->create();
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $service = Service::factory()->create(['duration_minutes' => 60, 'is_active' => true]);
        $pet = Pet::factory()->create();
        $futureDate = now()->addDays(3)->format('Y-m-d');

        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctorA->id,
            'booking_date' => $futureDate,
            'start_time' => '09:00',
        ])->assertStatus(201);

        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctorB->id,
            'booking_date' => $futureDate,
            'start_time' => '09:30',
        ])->assertStatus(422)->assertJsonValidationErrors(['pet_id']);
    }

    public function test_reservation_availability_rejects_mixed_date_and_start_at_with_422_instead_of_500(): void
    {
        $admin = User::factory()->admin()->create();

        $this->authAs($admin)
            ->getJson('/api/v1/reservations/availability?date=2026-12-20&start_at=2026-12-20%2010:00:00')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    public function test_reservation_conflict_normalizes_utc_and_jakarta_timezones(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['is_active' => true]);

        // 09:00-10:00 Asia/Jakarta (+07:00)
        $this->authAs($admin)->postJson('/api/v1/reservations', [
            'room_id' => $room->id,
            'start_at' => '2026-12-20T09:00:00+07:00',
            'end_at' => '2026-12-20T10:00:00+07:00',
        ])->assertStatus(201);

        // 02:30-03:30 UTC == 09:30-10:30 Asia/Jakarta -> must conflict!
        $this->authAs($admin)->postJson('/api/v1/reservations', [
            'room_id' => $room->id,
            'start_at' => '2026-12-20T02:30:00Z',
            'end_at' => '2026-12-20T03:30:00Z',
        ])->assertStatus(422)->assertJsonValidationErrors(['start_at']);
    }

    public function test_doctor_cannot_modify_or_cancel_standalone_clinic_reservation(): void
    {
        $doctor = User::factory()->doctor()->create();
        $room = Room::factory()->create();
        $standalone = Reservation::factory()->create([
            'room_id' => $room->id,
            'booking_id' => null,
            'status' => 'reserved',
        ]);

        $this->authAs($doctor)->patchJson("/api/v1/reservations/{$standalone->id}/status", [
            'status' => 'cancelled',
        ])->assertStatus(403);
    }

    public function test_emr_and_chat_attachments_require_auth_and_enforce_rbac(): void
    {
        Storage::fake('local');
        Event::fake([MessageSent::class]);

        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();

        // 1. EMR private attachment
        $booking = Booking::factory()->create(['doctor_id' => $doctorA->id, 'status' => 'in_progress']);
        $emrFile = UploadedFile::fake()->create('lab.pdf', 50, 'application/pdf');
        $emrRes = $this->authAs($doctorA)->post('/api/v1/medical-records', [
            'booking_id' => $booking->id,
            'diagnosis' => 'Normal',
            'treatment' => 'Observasi',
            'attachment_files' => [$emrFile],
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $emrId = $emrRes->json('data.id');
        // Unauthenticated -> 401 (reset cached sanctum guard & headers)
        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->getJson("/api/v1/medical-records/{$emrId}/attachments/0")->assertStatus(401);
        // Authenticated doctor -> 200
        $this->authAs($doctorA)->get("/api/v1/medical-records/{$emrId}/attachments/0")->assertStatus(200);

        // Arbitrary path injection on update -> 422
        $this->authAs($doctorA)->putJson("/api/v1/medical-records/{$emrId}", [
            'attachments' => ['https://evil.example/payload.pdf'],
        ])->assertStatus(422)->assertJsonValidationErrors(['attachments']);

        // 2. Chat private attachment + doctor isolation
        $conversation = Conversation::factory()->create(['doctor_id' => $doctorA->id, 'status' => 'open']);
        $chatFile = UploadedFile::fake()->image('ear.png');
        $msgRes = $this->authAs($doctorA)->post("/api/v1/conversations/{$conversation->id}/messages", [
            'body' => 'Lampiran foto',
            'attachment' => $chatFile,
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $msgId = $msgRes->json('data.id');
        // Unauthenticated -> 401
        $this->app['auth']->forgetGuards();
        $this->flushHeaders()->getJson("/api/v1/conversations/{$conversation->id}/messages/{$msgId}/attachment")->assertStatus(401);
        // Other doctor -> 403
        $this->app['auth']->forgetGuards();
        $this->authAs($doctorB)->get("/api/v1/conversations/{$conversation->id}/messages/{$msgId}/attachment")->assertStatus(403);
        // Assigned doctor -> 200
        $this->app['auth']->forgetGuards();
        $this->authAs($doctorA)->get("/api/v1/conversations/{$conversation->id}/messages/{$msgId}/attachment")->assertStatus(200);
    }

    public function test_historical_emr_with_past_follow_up_date_can_still_be_updated(): void
    {
        $doctor = User::factory()->doctor()->create();
        $booking = Booking::factory()->create(['doctor_id' => $doctor->id, 'status' => 'done']);
        $pastFollowUp = now()->subDays(10)->format('Y-m-d');

        $record = MedicalRecord::factory()->create([
            'booking_id' => $booking->id,
            'pet_id' => $booking->pet_id,
            'doctor_id' => $doctor->id,
            'follow_up_date' => $pastFollowUp,
        ]);

        // Re-submitting unchanged historical follow_up_date succeeds
        $this->authAs($doctor)->putJson("/api/v1/medical-records/{$record->id}", [
            'diagnosis' => 'Diagnosis terkoreksi',
            'treatment' => 'Tindakan terkoreksi',
            'follow_up_date' => $pastFollowUp,
        ])->assertStatus(200)->assertJsonPath('data.diagnosis', 'Diagnosis terkoreksi');
    }

    public function test_chat_endpoint_forces_staff_sender_type_preventing_owner_spoofing(): void
    {
        Event::fake([MessageSent::class]);

        $doctor = User::factory()->doctor()->create();
        $conversation = Conversation::factory()->create(['doctor_id' => $doctor->id, 'status' => 'open']);

        $res = $this->authAs($doctor)->postJson("/api/v1/conversations/{$conversation->id}/messages", [
            'body' => 'Coba spoof owner',
            'sender_type' => 'owner',
        ])->assertStatus(201);

        $res->assertJsonPath('data.sender_type', 'staff')
            ->assertJsonPath('data.sender_id', $doctor->id);
    }

    public function test_dashboard_summary_with_only_past_date_to_produces_valid_period_range(): void
    {
        $admin = User::factory()->admin()->create();
        $pastDateTo = now()->subMonthNoOverflow()->format('Y-m-15');
        $expectedFrom = now()->subMonthNoOverflow()->format('Y-m-01');

        $res = $this->authAs($admin)
            ->getJson("/api/v1/dashboard/summary?date_to={$pastDateTo}")
            ->assertStatus(200);

        $this->assertSame($expectedFrom, $res->json('data.period.from'));
        $this->assertSame($pastDateTo, $res->json('data.period.to'));
    }

    public function test_resetting_user_password_revokes_existing_sanctum_tokens(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create(['is_active' => true]);
        $oldToken = $doctor->createToken('web')->plainTextToken;

        $this->authAs($admin)->putJson("/api/v1/users/{$doctor->id}", [
            'password' => 'new-secure-password',
        ])->assertStatus(200);

        $this->assertSame(0, $doctor->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->flushHeaders()
            ->withHeader('Authorization', 'Bearer '.$oldToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_deactivated_user_receives_structured_account_deactivated_code(): void
    {
        $doctor = User::factory()->doctor()->create(['is_active' => false]);

        $this->authAs($doctor)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(403)
            ->assertJsonPath('code', 'ACCOUNT_DEACTIVATED');
    }

    public function test_booking_price_snapshot_preserves_historical_revenue_after_service_price_change(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();
        $service = Service::factory()->create(['price' => 150000, 'duration_minutes' => 30, 'is_active' => true]);
        $pet = Pet::factory()->create();
        $today = now()->format('Y-m-d');

        $createRes = $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $today,
            'start_time' => '09:00',
        ])->assertStatus(201);

        $booking = Booking::findOrFail($createRes->json('data.id'));
        $booking->update(['status' => 'done']);

        // Admin raises service price to 500,000 later
        $service->update(['price' => 500000]);

        $summaryRes = $this->authAs($admin)
            ->getJson("/api/v1/dashboard/summary?date={$today}")
            ->assertStatus(200);

        $this->assertSame(150000, (int) $summaryRes->json('data.revenue.today_completed'));
    }

    public function test_doctor_cannot_create_standalone_clinic_reservation(): void
    {
        $doctor = User::factory()->doctor()->create();
        $room = Room::factory()->create(['is_active' => true]);

        $this->authAs($doctor)->postJson('/api/v1/reservations', [
            'room_id' => $room->id,
            'start_at' => '2026-12-22T09:00:00+07:00',
            'end_at' => '2026-12-22T10:00:00+07:00',
            'notes' => 'Standalone clinic block',
        ])->assertStatus(403);
    }

    public function test_staff_user_endpoints_reject_customer_owner_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $ownerUser = User::factory()->owner()->create();
        $ownerProfile = Owner::factory()->create(['user_id' => $ownerUser->id]);

        $this->authAs($admin)
            ->getJson("/api/v1/users/{$ownerUser->id}")
            ->assertStatus(404);

        $this->authAs($admin)
            ->putJson("/api/v1/users/{$ownerUser->id}", ['role' => 'admin'])
            ->assertStatus(404);

        $this->authAs($admin)
            ->deleteJson("/api/v1/users/{$ownerUser->id}")
            ->assertStatus(404);

        $this->assertDatabaseHas('users', [
            'id' => $ownerUser->id,
            'role' => 'owner',
        ]);
        $this->assertDatabaseHas('owners', [
            'id' => $ownerProfile->id,
            'user_id' => $ownerUser->id,
        ]);
    }

    public function test_message_sent_broadcast_includes_portal_attachment_url_for_owner(): void
    {
        $doctor = User::factory()->doctor()->create();
        $ownerUser = User::factory()->owner()->create();
        $owner = Owner::factory()->create(['user_id' => $ownerUser->id]);
        $conversation = Conversation::factory()->create([
            'owner_id' => $owner->id,
            'doctor_id' => $doctor->id,
            'status' => 'open',
        ]);
        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'staff',
            'sender_id' => $doctor->id,
            'attachment_path' => 'chat-attachments/sample.png',
        ]);
        $message->load(['conversation', 'sender']);

        $payload = (new MessageSent($message))->broadcastWith();

        $this->assertStringContainsString(
            "/api/v1/conversations/{$conversation->id}/messages/{$message->id}/attachment",
            (string) $payload['message']['attachment_url'],
        );
        $this->assertStringContainsString(
            "/api/v1/portal/conversations/{$conversation->id}/messages/{$message->id}/attachment",
            (string) $payload['message']['portal_attachment_url'],
        );
    }

    public function test_conversation_updated_does_not_leak_assigned_conversation_to_unassigned_channel(): void
    {
        $doctor = User::factory()->doctor()->create();
        $owner = Owner::factory()->create();
        $conversation = Conversation::factory()->create([
            'owner_id' => $owner->id,
            'doctor_id' => $doctor->id,
            'status' => 'open',
        ]);

        foreach (['created', 'messages_read', 'status_changed', 'deleted'] as $action) {
            $channelNames = array_map(
                fn ($ch) => $ch->name,
                (new ConversationUpdated($conversation, $action))->broadcastOn(),
            );

            $this->assertNotContains('private-clinic.conversations.unassigned', $channelNames);
            $this->assertContains("private-doctors.{$doctor->id}.conversations", $channelNames);
        }

        // Only when newly assigned from unassigned (action=doctor_assigned, previousDoctorId=null)
        // should clinic.conversations.unassigned be notified to drop it from unassigned queue.
        $assignChannels = array_map(
            fn ($ch) => $ch->name,
            (new ConversationUpdated($conversation, 'doctor_assigned', null))->broadcastOn(),
        );
        $this->assertContains('private-clinic.conversations.unassigned', $assignChannels);
    }

    public function test_api_and_attachment_responses_include_security_headers(): void
    {
        Storage::fake('local');

        $doctor = User::factory()->doctor()->create();
        $owner = Owner::factory()->create();
        $conversation = Conversation::factory()->create([
            'owner_id' => $owner->id,
            'doctor_id' => $doctor->id,
            'status' => 'open',
        ]);
        $path = 'chat-attachments/security-header-check.png';
        Storage::disk('local')->put($path, 'fake-image-bytes');

        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'staff',
            'sender_id' => $doctor->id,
            'attachment_path' => $path,
        ]);

        $this->authAs($doctor)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->authAs($doctor)
            ->get("/api/v1/conversations/{$conversation->id}/messages/{$message->id}/attachment")
            ->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
    }

    public function test_pet_owner_cannot_be_reassigned_when_pet_has_medical_records(): void
    {
        $admin = User::factory()->admin()->create();
        $ownerA = Owner::factory()->create();
        $ownerB = Owner::factory()->create();
        $pet = Pet::factory()->create(['owner_id' => $ownerA->id]);
        MedicalRecord::factory()->create(['pet_id' => $pet->id]);

        $this->authAs($admin)
            ->putJson("/api/v1/pets/{$pet->id}", [
                'owner_id' => $ownerB->id,
                'name' => $pet->name,
                'species' => $pet->species,
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('pets', [
            'id' => $pet->id,
            'owner_id' => $ownerA->id,
        ]);
    }

    public function test_booking_index_date_filter_and_conflict_time_format_normalization(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create();
        $service = Service::factory()->create(['duration_minutes' => 60, 'is_active' => true]);
        $pet = Pet::factory()->create();
        $targetDate = now()->addDays(5)->format('Y-m-d');
        $otherDate = now()->addDays(6)->format('Y-m-d');

        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $targetDate,
            'start_time' => '09:00',
        ])->assertStatus(201);

        $this->authAs($admin)->postJson('/api/v1/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $otherDate,
            'start_time' => '09:00',
        ])->assertStatus(201);

        $res = $this->authAs($admin)
            ->getJson("/api/v1/bookings?date={$targetDate}")
            ->assertStatus(200);

        $this->assertCount(1, $res->json('data'));
        $this->assertSame($targetDate, $res->json('data.0.booking_date'));

        $bookingService = app(BookingService::class);
        // Back-to-back windows passed in H:i format must NOT false-conflict on SQLite
        $this->assertFalse($bookingService->hasDoctorConflict($doctor->id, $targetDate, '10:00', '11:00'));
        $this->assertFalse($bookingService->hasPetConflict($pet->id, $targetDate, '08:00', '09:00'));
        // Overlapping window passed in H:i format MUST conflict
        $this->assertTrue($bookingService->hasDoctorConflict($doctor->id, $targetDate, '09:30', '10:30'));
        $this->assertTrue($bookingService->hasPetConflict($pet->id, $targetDate, '09:30', '10:30'));
    }

    public function test_booking_code_generation_uses_true_max_sequence_past_999(): void
    {
        $date = '2026-12-25';
        Booking::factory()->create(['code' => 'BK-20261225-999', 'booking_date' => $date]);
        Booking::factory()->create(['code' => 'BK-20261225-002', 'booking_date' => $date]);

        $bookingService = app(BookingService::class);
        $this->assertSame('BK-20261225-1000', $bookingService->generateBookingCode($date));
        $this->assertSame('BK-20261225-1001', $bookingService->generateBookingCode($date, 1));
    }

    public function test_reservation_midnight_boundary_and_invalid_calendar_date_rejection(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['is_active' => true]);

        // Ends at exact midnight Dec 10 00:00:00 — must NOT appear on Dec 10 timeline/list
        Reservation::factory()->create([
            'room_id' => $room->id,
            'start_at' => '2026-12-09 22:00:00',
            'end_at' => '2026-12-10 00:00:00',
            'status' => 'reserved',
        ]);

        $listRes = $this->authAs($admin)
            ->getJson('/api/v1/reservations?date=2026-12-10')
            ->assertStatus(200);
        $this->assertCount(0, $listRes->json('data'));

        $availRes = $this->authAs($admin)
            ->getJson('/api/v1/reservations/availability?date=2026-12-10')
            ->assertStatus(200);
        $this->assertCount(0, $availRes->json('data.0.slots'));

        // Impossible calendar date must return 422 instead of rolling over to March 3
        $this->authAs($admin)
            ->getJson('/api/v1/reservations?date=2026-02-31')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }

    public function test_reservation_cannot_transition_to_in_use_for_inactive_room_or_cancelled_booking(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['is_active' => true]);
        $reservation = Reservation::factory()->create([
            'room_id' => $room->id,
            'booking_id' => null,
            'status' => 'reserved',
        ]);

        $room->update(['is_active' => false]);

        $this->authAs($admin)
            ->patchJson("/api/v1/reservations/{$reservation->id}/status", ['status' => 'in_use'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['room_id']);

        $activeRoom = Room::factory()->create(['is_active' => true]);
        $doneBooking = Booking::factory()->create(['status' => 'done']);
        $linkedReservation = Reservation::factory()->create([
            'room_id' => $activeRoom->id,
            'booking_id' => $doneBooking->id,
            'status' => 'reserved',
        ]);

        $this->authAs($admin)
            ->patchJson("/api/v1/reservations/{$linkedReservation->id}/status", ['status' => 'in_use'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['booking_id']);
    }

    public function test_dashboard_schedule_excludes_cancelled_room_reservations(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = User::factory()->doctor()->create(['is_active' => true]);
        $room = Room::factory()->create(['is_active' => true]);
        $date = now()->addDays(4)->format('Y-m-d');
        $booking = Booking::factory()->create([
            'doctor_id' => $doctor->id,
            'booking_date' => $date,
            'status' => 'confirmed',
        ]);

        Reservation::factory()->create([
            'room_id' => $room->id,
            'booking_id' => $booking->id,
            'start_at' => $date.' 09:00:00',
            'end_at' => $date.' 10:00:00',
            'status' => 'cancelled',
        ]);

        $scheduleRes = $this->authAs($admin)
            ->getJson("/api/v1/dashboard/schedule?date={$date}")
            ->assertStatus(200);

        $doctorEntry = collect($scheduleRes->json('data.staff_schedules'))
            ->firstWhere('doctor.id', $doctor->id);

        $this->assertNotNull($doctorEntry);
        $this->assertNull($doctorEntry['bookings'][0]['room']);
    }

    public function test_reverb_config_parses_multi_origin_frontend_urls_without_bogus_hosts(): void
    {
        $keys = ['FRONTEND_URL', 'REVERB_ALLOWED_ORIGINS', 'APP_ENV'];
        $backupEnv = [];
        $backupServer = [];
        $backupGetenv = [];

        foreach ($keys as $key) {
            $backupEnv[$key] = array_key_exists($key, $_ENV) ? $_ENV[$key] : null;
            $backupServer[$key] = array_key_exists($key, $_SERVER) ? $_SERVER[$key] : null;
            $backupGetenv[$key] = getenv($key);
        }

        $setVar = static function (string $key, string $value): void {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv($key.'='.$value);
        };

        try {
            $setVar('REVERB_ALLOWED_ORIGINS', '');
            $setVar('APP_ENV', 'production');
            $setVar('FRONTEND_URL', 'https://app.petcare.id:8443,https://portal.petcare.id/');

            $config = require config_path('reverb.php');
            $origins = $config['apps']['apps'][0]['allowed_origins'];

            $this->assertSame(['app.petcare.id', 'portal.petcare.id'], $origins);
            $this->assertNotContains('localhost', $origins);
            $this->assertNotContains('https', $origins);
        } finally {
            foreach ($keys as $key) {
                if ($backupEnv[$key] === null) {
                    unset($_ENV[$key]);
                } else {
                    $_ENV[$key] = $backupEnv[$key];
                }

                if ($backupServer[$key] === null) {
                    unset($_SERVER[$key]);
                } else {
                    $_SERVER[$key] = $backupServer[$key];
                }

                putenv($backupGetenv[$key] === false ? $key : $key.'='.$backupGetenv[$key]);
            }
        }
    }

    public function test_owner_portal_resources_hide_staff_emails_and_internal_booking_notes(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'secret-admin@petcare.id']);
        $doctor = User::factory()->doctor()->create(['email' => 'secret-doc@petcare.id']);
        $ownerUser = User::factory()->owner()->create();
        $owner = Owner::factory()->create(['user_id' => $ownerUser->id]);
        $pet = Pet::factory()->create(['owner_id' => $owner->id]);

        $booking = Booking::factory()->create([
            'pet_id' => $pet->id,
            'owner_id' => $owner->id,
            'doctor_id' => $doctor->id,
            'status' => 'done',
            'notes' => 'INTERNAL CLINIC NOTE',
        ]);
        $emr = MedicalRecord::factory()->create([
            'booking_id' => $booking->id,
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
        ]);
        $conv = Conversation::factory()->create([
            'owner_id' => $owner->id,
            'doctor_id' => $doctor->id,
        ]);
        Message::factory()->create([
            'conversation_id' => $conv->id,
            'sender_type' => 'staff',
            'sender_id' => $admin->id,
            'body' => 'Balasan admin',
        ]);

        $bookingRes = $this->authAs($ownerUser)->getJson('/api/v1/portal/bookings')->assertStatus(200);
        $this->assertArrayNotHasKey('notes', $bookingRes->json('data.0'));
        $this->assertArrayNotHasKey('email', $bookingRes->json('data.0.doctor'));

        $emrRes = $this->authAs($ownerUser)->getJson("/api/v1/portal/medical-records/{$emr->id}")->assertStatus(200);
        $this->assertArrayNotHasKey('email', $emrRes->json('data.doctor'));

        $convRes = $this->authAs($ownerUser)->getJson("/api/v1/portal/conversations/{$conv->id}")->assertStatus(200);
        $this->assertArrayNotHasKey('email', $convRes->json('data.doctor'));
        $this->assertArrayNotHasKey('email', $convRes->json('data.messages.0.sender'));
    }

    public function test_doctor_reservation_endpoints_isolate_other_doctors_and_mask_availability_pii(): void
    {
        $doctorA = User::factory()->doctor()->create();
        $doctorB = User::factory()->doctor()->create();
        $room = Room::factory()->create(['is_active' => true]);
        $ownerSecret = Owner::factory()->create([
            'name' => 'Secret Owner',
            'phone' => '081999888777',
            'email' => 'secret@owner.test',
        ]);
        $pet = Pet::factory()->create(['owner_id' => $ownerSecret->id]);
        $bookingB = Booking::factory()->create([
            'pet_id' => $pet->id,
            'owner_id' => $ownerSecret->id,
            'doctor_id' => $doctorB->id,
            'status' => 'confirmed',
        ]);
        $resB = Reservation::factory()->create([
            'room_id' => $room->id,
            'booking_id' => $bookingB->id,
            'start_at' => '2026-12-28 09:00:00',
            'end_at' => '2026-12-28 11:00:00',
            'status' => 'reserved',
            'notes' => 'Rahasia operasi dokter B',
        ]);

        // index() excludes other doctor's reservation
        $this->authAs($doctorA)
            ->getJson('/api/v1/reservations')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        // show() returns 403 for other doctor's reservation
        $this->authAs($doctorA)
            ->getJson("/api/v1/reservations/{$resB->id}")
            ->assertStatus(403);

        // availability() shows busy window without leaking PII/notes
        $avail = $this->authAs($doctorA)
            ->getJson('/api/v1/reservations/availability?date=2026-12-28')
            ->assertStatus(200);
        $slot = $avail->json('data.0.slots.0');
        $this->assertSame($resB->id, $slot['id']);
        $this->assertNull($slot['booking']);
        $this->assertNull($slot['notes']);
        $this->assertFalse($slot['is_own_booking']);
    }

    public function test_broadcast_channels_reject_malformed_ids_and_omit_shared_conversation_channel(): void
    {
        require base_path('routes/channels.php');
        $channels = Broadcast::getChannels();

        $ownerUser = User::factory()->owner()->create();
        $owner = Owner::factory()->create(['user_id' => $ownerUser->id]);
        $doctor = User::factory()->doctor()->create();
        $conversation = Conversation::factory()->create([
            'owner_id' => $owner->id,
            'doctor_id' => $doctor->id,
        ]);

        $ownerCb = $channels->get('owners.{ownerId}.conversations') ?? $channels->get('private-owners.{ownerId}.conversations');
        $doctorCb = $channels->get('doctors.{doctorId}.conversations') ?? $channels->get('private-doctors.{doctorId}.conversations');
        $convCb = $channels->get('conversations.{conversationId}') ?? $channels->get('private-conversations.{conversationId}');

        $this->assertFalse($ownerCb($ownerUser, $owner->id.'evil'));
        $this->assertFalse($doctorCb($doctor, $doctor->id.'foo'));
        $this->assertFalse($convCb($doctor, $conversation->id.'bar'));

        $message = Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'staff',
            'sender_id' => $doctor->id,
        ]);
        $message->load('conversation');

        $msgChannels = array_map(fn ($c) => $c->name, (new MessageSent($message))->broadcastOn());
        $updChannels = array_map(fn ($c) => $c->name, (new ConversationUpdated($conversation, 'status_changed'))->broadcastOn());

        $this->assertNotContains("private-conversations.{$conversation->id}", $msgChannels);
        $this->assertNotContains("private-conversations.{$conversation->id}", $updChannels);
    }

    public function test_owner_cannot_cancel_booking_with_in_use_room_or_inject_notes_or_book_past_time(): void
    {
        $doctor = User::factory()->doctor()->create(['is_active' => true]);
        $service = Service::factory()->create(['duration_minutes' => 30, 'is_active' => true]);
        $ownerUser = User::factory()->owner()->create();
        $owner = Owner::factory()->create(['user_id' => $ownerUser->id]);
        $pet = Pet::factory()->create(['owner_id' => $owner->id]);
        $futureDate = now()->addDays(2)->format('Y-m-d');

        // Owner notes injection is stripped
        $created = $this->authAs($ownerUser)->postJson('/api/v1/portal/bookings', [
            'pet_id' => $pet->id,
            'service_id' => $service->id,
            'doctor_id' => $doctor->id,
            'booking_date' => $futureDate,
            'start_time' => '10:00',
            'complaint' => 'Batuk ringan',
            'notes' => 'FORGED INTERNAL NOTE',
        ])->assertStatus(201);

        $booking = Booking::findOrFail($created->json('data.id'));
        $this->assertNull($booking->notes);

        // Past time on today rejected for owner
        $today = now(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
        $pastTime = now(config('app.timezone', 'Asia/Jakarta'))->subMinutes(30);
        if ($pastTime->format('Y-m-d') === $today) {
            $this->authAs($ownerUser)->postJson('/api/v1/portal/bookings', [
                'pet_id' => $pet->id,
                'service_id' => $service->id,
                'doctor_id' => $doctor->id,
                'booking_date' => $today,
                'start_time' => $pastTime->format('H:i'),
            ])->assertStatus(422)->assertJsonValidationErrors(['start_time']);
        }

        // Cannot cancel when room reservation is actively in_use
        $booking->update(['status' => 'confirmed']);
        $room = Room::factory()->create(['is_active' => true]);
        Reservation::factory()->create([
            'room_id' => $room->id,
            'booking_id' => $booking->id,
            'status' => 'in_use',
        ]);

        $this->authAs($ownerUser)
            ->deleteJson("/api/v1/portal/bookings/{$booking->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_deleting_portal_owner_cleans_up_linked_user_and_room_deactivation_is_guarded(): void
    {
        $admin = User::factory()->admin()->create();
        $ownerUser = User::factory()->owner()->create(['email' => 'portal-cleanup@example.com']);
        $owner = Owner::factory()->create([
            'user_id' => $ownerUser->id,
            'email' => 'portal-cleanup@example.com',
        ]);

        // Updating owner name syncs to linked user
        $this->authAs($admin)
            ->putJson("/api/v1/owners/{$owner->id}", [
                'name' => 'Nama Sinkron',
                'phone' => $owner->phone,
                'email' => 'portal-cleanup@example.com',
            ])
            ->assertStatus(200);
        $this->assertDatabaseHas('users', ['id' => $ownerUser->id, 'name' => 'Nama Sinkron']);

        // Deleting owner cleans up linked owner user account atomically
        $this->authAs($admin)
            ->deleteJson("/api/v1/owners/{$owner->id}")
            ->assertStatus(200);
        $this->assertDatabaseMissing('owners', ['id' => $owner->id]);
        $this->assertDatabaseMissing('users', ['id' => $ownerUser->id]);

        // Room with active reservation cannot be deactivated -> 409
        $room = Room::factory()->create(['is_active' => true]);
        Reservation::factory()->create(['room_id' => $room->id, 'status' => 'reserved']);
        $this->authAs($admin)
            ->putJson("/api/v1/rooms/{$room->id}", ['is_active' => false])
            ->assertStatus(409);

        // Attachment index overflow returns 404 (not 500 TypeError)
        $emr = MedicalRecord::factory()->create();
        $this->authAs($admin)
            ->get("/api/v1/medical-records/{$emr->id}/attachments/99999999999999999999")
            ->assertStatus(404);
    }

    public function test_retroactive_medical_record_does_not_overwrite_latest_pet_weight_and_supports_url_attachment_retention(): void
    {
        Storage::fake('local');

        $doctor = User::factory()->doctor()->create();
        $pet = Pet::factory()->create(['weight' => 4.0]);

        $olderBooking = Booking::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
            'booking_date' => '2026-12-01',
            'start_time' => '09:00:00',
            'status' => 'done',
        ]);
        $newerBooking = Booking::factory()->create([
            'pet_id' => $pet->id,
            'doctor_id' => $doctor->id,
            'booking_date' => '2026-12-10',
            'start_time' => '10:00:00',
            'status' => 'done',
        ]);

        // Record newer visit first -> pet weight becomes 5.2 kg
        $newerRes = $this->authAs($doctor)->post('/api/v1/medical-records', [
            'booking_id' => $newerBooking->id,
            'diagnosis' => 'Sehat kontrol',
            'treatment' => 'Vaksin booster',
            'weight_at_visit' => 5.2,
            'attachment_files' => [
                UploadedFile::fake()->image('file-a.png'),
                UploadedFile::fake()->image('file-b.png'),
            ],
        ], ['Accept' => 'application/json'])->assertStatus(201);

        $this->assertEquals(5.2, (float) $pet->fresh()->weight);

        // Backfill older Dec 1 visit -> must NOT overwrite pet weight from 5.2 back to 3.4
        $this->authAs($doctor)->postJson('/api/v1/medical-records', [
            'booking_id' => $olderBooking->id,
            'diagnosis' => 'Flu ringan lampau',
            'treatment' => 'Obat flu',
            'weight_at_visit' => 3.4,
        ])->assertStatus(201);

        $this->assertEquals(5.2, (float) $pet->fresh()->weight);

        // Selective attachment retention using canonical URL returned by MedicalRecordResource
        $recordId = $newerRes->json('data.id');
        $firstUrl = $newerRes->json('data.attachments.0');
        $updateRes = $this->authAs($doctor)->putJson("/api/v1/medical-records/{$recordId}", [
            'attachments' => [$firstUrl],
        ])->assertStatus(200);

        $this->assertCount(1, $updateRes->json('data.attachments'));
    }
}
