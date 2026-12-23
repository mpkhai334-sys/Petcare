<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_triage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('owners')->cascadeOnDelete();
            $table->foreignId('pet_id')->nullable()->constrained('pets')->nullOnDelete();
            $table->text('symptoms');
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->string('engine', 32);
            $table->string('model_name', 64)->nullable();
            $table->string('fallback_reason', 64)->nullable();
            $table->string('urgency_level', 20);
            $table->text('summary');
            $table->json('care_tips');
            $table->foreignId('recommended_service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->foreignId('recommended_doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('recommendation_reason');
            $table->json('sources_used');
            $table->string('vaccine_alert', 255)->nullable();
            $table->string('user_decision', 32)->default('pending');
            $table->string('decision_note', 255)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_triage_logs');
    }
};
