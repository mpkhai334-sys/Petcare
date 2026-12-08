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
            $table->decimal('price', 12, 2)->nullable()->after('end_time');
            $table->index(['booking_date', 'status'], 'bookings_booking_date_status_index');
        });

        // Backfill snapshot harga booking eksisting dari katalog services
        DB::statement(
            'UPDATE bookings SET price = (SELECT price FROM services WHERE services.id = bookings.service_id) WHERE price IS NULL'
        );

        Schema::table('conversations', function (Blueprint $table) {
            $table->index(['doctor_id', 'status'], 'conversations_doctor_id_status_index');
            $table->index('last_message_at', 'conversations_last_message_at_index');
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'sender_type', 'read_at'], 'messages_unread_lookup_index');
        });

        // Perketat FK dari CASCADE ke RESTRICT di MySQL/PostgreSQL agar penghapusan master tidak memusnahkan histori klinis
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropForeign(['pet_id']);
                $table->dropForeign(['owner_id']);
                $table->dropForeign(['service_id']);
                $table->dropForeign(['doctor_id']);
                $table->dropForeign(['created_by']);

                $table->foreign('pet_id')->references('id')->on('pets')->restrictOnDelete();
                $table->foreign('owner_id')->references('id')->on('owners')->restrictOnDelete();
                $table->foreign('service_id')->references('id')->on('services')->restrictOnDelete();
                $table->foreign('doctor_id')->references('id')->on('users')->restrictOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
            });

            Schema::table('medical_records', function (Blueprint $table) {
                $table->dropForeign(['booking_id']);
                $table->dropForeign(['pet_id']);
                $table->dropForeign(['doctor_id']);

                $table->foreign('booking_id')->references('id')->on('bookings')->restrictOnDelete();
                $table->foreign('pet_id')->references('id')->on('pets')->restrictOnDelete();
                $table->foreign('doctor_id')->references('id')->on('users')->restrictOnDelete();
            });

            Schema::table('reservations', function (Blueprint $table) {
                $table->dropForeign(['room_id']);
                $table->foreign('room_id')->references('id')->on('rooms')->restrictOnDelete();
            });

            Schema::table('messages', function (Blueprint $table) {
                $table->dropIndex(['conversation_id']);
            });
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb', 'pgsql'], true)) {
            Schema::table('messages', function (Blueprint $table) {
                $table->index('conversation_id');
            });

            Schema::table('reservations', function (Blueprint $table) {
                $table->dropForeign(['room_id']);
                $table->foreign('room_id')->references('id')->on('rooms')->cascadeOnDelete();
            });

            Schema::table('medical_records', function (Blueprint $table) {
                $table->dropForeign(['booking_id']);
                $table->dropForeign(['pet_id']);
                $table->dropForeign(['doctor_id']);

                $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
                $table->foreign('pet_id')->references('id')->on('pets')->cascadeOnDelete();
                $table->foreign('doctor_id')->references('id')->on('users')->cascadeOnDelete();
            });

            Schema::table('bookings', function (Blueprint $table) {
                $table->dropForeign(['pet_id']);
                $table->dropForeign(['owner_id']);
                $table->dropForeign(['service_id']);
                $table->dropForeign(['doctor_id']);
                $table->dropForeign(['created_by']);

                $table->foreign('pet_id')->references('id')->on('pets')->cascadeOnDelete();
                $table->foreign('owner_id')->references('id')->on('owners')->cascadeOnDelete();
                $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
                $table->foreign('doctor_id')->references('id')->on('users')->cascadeOnDelete();
                $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_unread_lookup_index');
        });

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_doctor_id_status_index');
            $table->dropIndex('conversations_last_message_at_index');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('bookings_booking_date_status_index');
            $table->dropColumn('price');
        });
    }
};
