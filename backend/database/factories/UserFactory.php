<?php

namespace Database\Factories;

use App\Models\DoctorSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'doctor',
            'specialization' => null,
            'avatar' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if ($user->role !== 'doctor' || $user->schedules()->exists()) {
                return;
            }

            $rows = [];
            $now = now();
            for ($day = 1; $day <= 7; $day++) {
                $rows[] = [
                    'doctor_id' => $user->id,
                    'day_of_week' => $day,
                    'start_time' => '08:00:00',
                    'end_time' => '20:00:00',
                    'slot_interval_minutes' => 30,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DoctorSchedule::insert($rows);
        });
    }

    /**
     * Create doctor without default weekly schedules.
     */
    public function withoutSchedules(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->schedules()->delete();
        });
    }

    /**
     * Indicate that the user is an admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'specialization' => null,
        ]);
    }

    /**
     * Indicate that the user is a doctor.
     */
    public function doctor(?string $specialization = null): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'doctor',
            'specialization' => $specialization ?? fake()->randomElement(['Bedah Hewan', 'Dermatologi Hewan', 'Gigi & Mulut Hewan']),
        ]);
    }

    /**
     * Indicate that the user is a customer (pet owner).
     */
    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'customer',
            'specialization' => null,
        ]);
    }

    /**
     * Indicate that the user is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
