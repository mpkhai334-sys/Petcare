<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'             => fake()->unique()->words(2, true),
            'category'         => fake()->randomElement(['Preventif', 'Umum', 'Bedah', 'Diagnostik', 'Dental']),
            'price'            => fake()->randomElement([100000, 150000, 250000, 500000]),
            'duration_minutes' => fake()->randomElement([30, 45, 60, 90]),
            'is_active'        => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
