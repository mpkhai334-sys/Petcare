<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 (Senin) - 7 (Minggu)
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('slot_interval_minutes')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['doctor_id', 'day_of_week', 'is_active'], 'doc_sched_doctor_day_active_idx');
        });

        Schema::create('doctor_schedule_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 20); // off | custom_hours
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('reason', 255);
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes', 255)->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'date', 'status'], 'doc_override_doctor_date_status_idx');
            $table->index(['status', 'date'], 'doc_override_status_date_idx');
        });

        // Backfill jadwal default Senin-Sabtu 08:00-17:00 untuk dokter eksisting
        $doctorIds = DB::table('users')->where('role', 'doctor')->pluck('id');
        if ($doctorIds->isNotEmpty()) {
            $now = now();
            $rows = [];
            foreach ($doctorIds as $doctorId) {
                for ($day = 1; $day <= 6; $day++) {
                    $rows[] = [
                        'doctor_id' => $doctorId,
                        'day_of_week' => $day,
                        'start_time' => '08:00:00',
                        'end_time' => '17:00:00',
                        'slot_interval_minutes' => 30,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            DB::table('doctor_schedules')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_schedule_overrides');
        Schema::dropIfExists('doctor_schedules');
    }
};
