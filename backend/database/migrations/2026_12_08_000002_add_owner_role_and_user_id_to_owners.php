<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'doctor', 'owner') NOT NULL DEFAULT 'doctor'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('doctor')->change();
            });
        }

        Schema::table('owners', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->after('id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->dropColumn('user_id');
        });

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $hasOwnerCreatedBookings = DB::table('bookings')
                ->join('users', 'bookings.created_by', '=', 'users.id')
                ->whereIn('users.role', ['owner', 'customer'])
                ->exists();

            if (! $hasOwnerCreatedBookings) {
                DB::table('users')->whereIn('role', ['owner', 'customer'])->delete();
                DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'doctor') NOT NULL DEFAULT 'doctor'");
            }
        }
    }
};
