<?php

use App\Http\Controllers\Api\AccountRecoveryController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\DashboardAiController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DoctorScheduleController;
use App\Http\Controllers\Api\MedicalRecordController;
use App\Http\Controllers\Api\OwnerController;
use App\Http\Controllers\Api\PetController;
use App\Http\Controllers\Api\PortalAiController;
use App\Http\Controllers\Api\PortalController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VaccinationRecordController;
use Illuminate\Support\Facades\Route;

// Ping test (Fase 1 DoD)
Route::get('/ping', fn () => response()->json(['message' => 'pong', 'app' => 'PetCare API']));

Route::prefix('v1')->group(function () {
    // Auth routes (Fase 3 + Customer Sign Up + Email Recovery) - Rate limited untuk proteksi brute force & spam
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('auth/email/verify', [AccountRecoveryController::class, 'verifyEmail'])->middleware('throttle:email-verify-confirm');
    Route::post('auth/forgot-password', [AccountRecoveryController::class, 'forgotPassword'])->middleware('throttle:forgot-password');
    Route::post('auth/reset-password', [AccountRecoveryController::class, 'resetPassword'])->middleware('throttle:reset-password');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::middleware('active')->group(function () {
            Route::get('auth/me', [AuthController::class, 'me']);
            Route::put('auth/password', [AuthController::class, 'changePassword'])->middleware('throttle:password-change');
            Route::post('auth/email/verification-notification', [AccountRecoveryController::class, 'sendVerificationNotification'])
                ->middleware('throttle:email-verification');

            // Shared Master Data & Transactional access (Admin & Doctor)
            Route::middleware('role:admin,doctor')->group(function () {
                Route::apiResource('owners', OwnerController::class)->except(['destroy']);
                Route::get('owners/{owner}/pets', [OwnerController::class, 'pets']);

                Route::apiResource('pets', PetController::class)->except(['destroy']);
                Route::get('pets/{pet}/photo', [PetController::class, 'photo'])->name('pets.photo');

                Route::apiResource('services', ServiceController::class)->only(['index', 'show']);
                Route::apiResource('rooms', RoomController::class)->only(['index', 'show']);

                Route::get('doctors', [UserController::class, 'doctors']);
                Route::get('doctors/{doctor}/schedules', [DoctorScheduleController::class, 'index']);
                Route::get('doctors/{doctor}/available-slots', [DoctorScheduleController::class, 'availableSlots']);
                Route::get('doctor-schedule-overrides', [DoctorScheduleController::class, 'listOverrides']);
                Route::post('doctor-schedule-overrides', [DoctorScheduleController::class, 'storeOverride']);
                Route::delete('doctor-schedule-overrides/{doctorScheduleOverride}', [DoctorScheduleController::class, 'destroyOverride']);

                // Booking Module (Fase 5)
                Route::apiResource('bookings', BookingController::class)->except(['update']);
                Route::patch('bookings/{booking}/status', [BookingController::class, 'updateStatus']);

                // Fase 6: Room Reservations (Admin & Doctor)
                Route::get('reservations/availability', [ReservationController::class, 'availability']);
                Route::apiResource('reservations', ReservationController::class)->except(['destroy']);
                Route::patch('reservations/{reservation}/status', [ReservationController::class, 'updateStatus']);

                // Fase 6B: Medical Records read/history (Admin & Doctor)
                Route::get('medical-records', [MedicalRecordController::class, 'index']);
                Route::get('medical-records/{medicalRecord}', [MedicalRecordController::class, 'show']);
                Route::get('medical-records/{medicalRecord}/attachments/{index}', [MedicalRecordController::class, 'downloadAttachment'])
                    ->where('index', '[0-9]{1,4}')
                    ->name('medical-records.attachments.show');
                Route::get('pets/{pet}/medical-records', [MedicalRecordController::class, 'byPet']);

                // Buku Vaksin Digital read/history (Admin & Doctor)
                Route::get('vaccinations', [VaccinationRecordController::class, 'index']);
                Route::get('vaccinations/{vaccinationRecord}', [VaccinationRecordController::class, 'show']);
                Route::get('pets/{pet}/vaccinations', [VaccinationRecordController::class, 'byPet']);

                // Fase 7: Dashboard Analytics & Schedule (Admin & Doctor)
                Route::get('dashboard/summary', [DashboardController::class, 'summary']);
                Route::get('dashboard/top-treatments', [DashboardController::class, 'topTreatments']);
                Route::get('dashboard/schedule', [DashboardController::class, 'schedule']);
                Route::get('dashboard/visits-trend', [DashboardController::class, 'visitsTrend']);
                Route::get('dashboard/species-distribution', [DashboardController::class, 'speciesDistribution']);
                Route::get('dashboard/ai-insight', [DashboardAiController::class, 'insight'])
                    ->middleware('throttle:ai-insight');

                // Fase 8: Chat Konsultasi Realtime (Admin & Doctor)
                Route::get('conversations', [ConversationController::class, 'index']);
                Route::post('conversations', [ConversationController::class, 'store']);
                Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
                Route::get('conversations/{conversation}/messages', [ConversationController::class, 'messages']);
                Route::get('conversations/{conversation}/messages/{message}/attachment', [ConversationController::class, 'downloadAttachment'])
                    ->name('conversations.messages.attachment');
                Route::post('conversations/{conversation}/messages', [ConversationController::class, 'sendMessage'])
                    ->middleware('throttle:staff-upload');
                Route::patch('conversations/{conversation}/read', [ConversationController::class, 'markAsRead']);
                Route::patch('conversations/{conversation}/status', [ConversationController::class, 'updateStatus']);
            });

            // Doctor-only Medical Records & Buku Vaksin write access
            Route::middleware('role:doctor')->group(function () {
                Route::post('medical-records', [MedicalRecordController::class, 'store'])->middleware('throttle:staff-upload');
                Route::put('medical-records/{medicalRecord}', [MedicalRecordController::class, 'update'])->middleware('throttle:staff-upload');
                Route::patch('medical-records/{medicalRecord}', [MedicalRecordController::class, 'update'])->middleware('throttle:staff-upload');

                Route::post('vaccinations', [VaccinationRecordController::class, 'store']);
                Route::put('vaccinations/{vaccinationRecord}', [VaccinationRecordController::class, 'update']);
                Route::patch('vaccinations/{vaccinationRecord}', [VaccinationRecordController::class, 'update']);
            });

            // Admin-only Master Data, Reservations & Chat management access
            Route::middleware('role:admin')->group(function () {
                Route::delete('owners/{owner}', [OwnerController::class, 'destroy']);
                Route::delete('pets/{pet}', [PetController::class, 'destroy']);
                Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy']);
                Route::delete('vaccinations/{vaccinationRecord}', [VaccinationRecordController::class, 'destroy']);

                Route::patch('conversations/{conversation}/assign', [ConversationController::class, 'assignDoctor']);
                Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy']);

                Route::apiResource('services', ServiceController::class)->only(['store', 'update', 'destroy']);
                Route::apiResource('rooms', RoomController::class)->only(['store', 'update', 'destroy']);
                Route::apiResource('users', UserController::class);

                // Admin-only Doctor Schedule management & leave approval
                Route::post('doctors/{doctor}/schedules', [DoctorScheduleController::class, 'store']);
                Route::put('doctor-schedules/{doctorSchedule}', [DoctorScheduleController::class, 'update']);
                Route::patch('doctor-schedules/{doctorSchedule}', [DoctorScheduleController::class, 'update']);
                Route::delete('doctor-schedules/{doctorSchedule}', [DoctorScheduleController::class, 'destroy']);
                Route::patch('doctor-schedule-overrides/{doctorScheduleOverride}/review', [DoctorScheduleController::class, 'reviewOverride']);
            });

            // Customer Portal routes (terisolasi ketat per owner_id)
            Route::prefix('portal')->middleware('role:customer')->group(function () {
                Route::get('profile', [PortalController::class, 'profile']);
                Route::put('profile', [PortalController::class, 'updateProfile']);

                Route::get('catalog/services', [PortalController::class, 'catalogServices']);
                Route::get('catalog/doctors', [PortalController::class, 'catalogDoctors']);
                Route::get('catalog/doctors/{doctor}/schedules', [DoctorScheduleController::class, 'index']);
                Route::get('catalog/doctors/{doctor}/available-slots', [DoctorScheduleController::class, 'availableSlots']);

                Route::get('pets', [PortalController::class, 'pets']);
                Route::post('pets', [PortalController::class, 'storePet']);
                Route::put('pets/{pet}', [PortalController::class, 'updatePet']);
                Route::delete('pets/{pet}', [PortalController::class, 'destroyPet']);
                Route::get('pets/{pet}/photo', [PortalController::class, 'showPetPhoto'])->name('portal.pets.photo');

                Route::get('bookings', [PortalController::class, 'bookings']);
                Route::post('bookings', [PortalController::class, 'storeBooking'])->middleware('throttle:portal-booking');
                Route::delete('bookings/{booking}', [PortalController::class, 'cancelBooking']);

                Route::get('medical-records', [PortalController::class, 'medicalRecords']);
                Route::get('medical-records/{medicalRecord}', [PortalController::class, 'showMedicalRecord']);
                Route::get('medical-records/{medicalRecord}/attachments/{index}', [PortalController::class, 'downloadMedicalRecordAttachment'])
                    ->where('index', '[0-9]{1,4}')
                    ->name('portal.medical-records.attachments.show');

                Route::get('vaccinations', [PortalController::class, 'vaccinations']);
                Route::get('vaccinations/{vaccinationRecord}', [PortalController::class, 'showVaccination']);

                Route::get('conversations', [PortalController::class, 'conversations']);
                Route::post('conversations', [PortalController::class, 'storeConversation'])->middleware('throttle:portal-chat');
                Route::get('conversations/{conversation}', [PortalController::class, 'showConversation']);
                Route::post('conversations/{conversation}/messages', [PortalController::class, 'sendMessage'])->middleware('throttle:portal-chat');
                Route::get('conversations/{conversation}/messages/{message}/attachment', [PortalController::class, 'downloadChatAttachment'])
                    ->name('portal.conversations.messages.attachment');

                // PetCare Hybrid AI Assistant (Customer Portal, terisolasi per owner_id)
                Route::get('ai/triage', [PortalAiController::class, 'index']);
                Route::post('ai/triage', [PortalAiController::class, 'store'])->middleware('throttle:ai-assistant');
                Route::patch('ai/triage/{aiTriageLog}/decision', [PortalAiController::class, 'updateDecision']);
                Route::delete('ai/triage/{aiTriageLog}', [PortalAiController::class, 'destroy']);
            });
        });
    });
});
