<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['pet_id', 'booking_date'], 'bookings_pet_date_idx');
            $table->index(['owner_id', 'booking_date', 'start_time'], 'bookings_owner_date_time_idx');
            $table->index(['doctor_id', 'booking_date', 'status'], 'bookings_doctor_date_status_idx');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->index(['room_id', 'status', 'start_at', 'end_at'], 'reservations_room_status_window_idx');
            $table->index(['booking_id', 'status'], 'reservations_booking_status_idx');
        });

        Schema::table('medical_records', function (Blueprint $table) {
            $table->index(['doctor_id', 'follow_up_date'], 'medical_records_doctor_followup_idx');
            $table->index(['doctor_id', 'created_at'], 'medical_records_doctor_created_idx');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->index(['sender_type', 'sender_id'], 'messages_sender_type_id_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'is_active'], 'users_role_active_idx');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('pets', function (Blueprint $table) {
                $table->dropForeign(['owner_id']);
                $table->foreign('owner_id')->references('id')->on('owners')->restrictOnDelete();
            });

            Schema::table('conversations', function (Blueprint $table) {
                $table->dropForeign(['owner_id']);
                $table->foreign('owner_id')->references('id')->on('owners')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('conversations', function (Blueprint $table) {
                $table->dropForeign(['owner_id']);
                $table->foreign('owner_id')->references('id')->on('owners')->cascadeOnDelete();
            });

            Schema::table('pets', function (Blueprint $table) {
                $table->dropForeign(['owner_id']);
                $table->foreign('owner_id')->references('id')->on('owners')->cascadeOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_active_idx');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_sender_type_id_idx');
        });

        Schema::table('medical_records', function (Blueprint $table) {
            $table->dropIndex('medical_records_doctor_followup_idx');
            $table->dropIndex('medical_records_doctor_created_idx');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex('reservations_room_status_window_idx');
            $table->dropIndex('reservations_booking_status_idx');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_pet_date_idx');
            $table->dropIndex('bookings_owner_date_time_idx');
            $table->dropIndex('bookings_doctor_date_status_idx');
        });
    }
};
