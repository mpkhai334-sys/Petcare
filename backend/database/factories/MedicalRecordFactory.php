<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalRecord>
 */
class MedicalRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id'      => Booking::factory(),
            'pet_id'          => fn (array $attributes) => Booking::find($attributes['booking_id'])?->pet_id ?? Pet::factory(),
            'doctor_id'       => fn (array $attributes) => Booking::find($attributes['booking_id'])?->doctor_id ?? User::factory()->doctor(),
            'diagnosis'       => fake()->sentence(8),
            'treatment'       => fake()->sentence(10),
            'prescription'    => null,
            'weight_at_visit' => fake()->randomFloat(2, 1, 30),
            'follow_up_date'  => null,
            'attachments'     => null,
        ];
    }
}
