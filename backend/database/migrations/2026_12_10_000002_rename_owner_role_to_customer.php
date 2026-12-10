<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'doctor', 'owner', 'customer') NOT NULL DEFAULT 'doctor'");
            DB::table('users')->where('role', 'owner')->update(['role' => 'customer']);
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'doctor', 'customer') NOT NULL DEFAULT 'doctor'");
        } else {
            DB::table('users')->where('role', 'owner')->update(['role' => 'customer']);
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'doctor', 'owner', 'customer') NOT NULL DEFAULT 'doctor'");
            DB::table('users')->where('role', 'customer')->update(['role' => 'owner']);
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'doctor', 'owner') NOT NULL DEFAULT 'doctor'");
        } else {
            DB::table('users')->where('role', 'customer')->update(['role' => 'owner']);
        }
    }
};
