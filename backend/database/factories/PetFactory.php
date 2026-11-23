<?php

namespace Database\Factories;

use App\Models\Owner;
use App\Models\Pet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pet>
 */
class PetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $species = fake()->randomElement(['dog', 'cat', 'other']);
        $breed = match ($species) {
            'dog'   => fake()->randomElement(['Labrador', 'Poodle', 'Shih Tzu', 'Beagle']),
            'cat'   => fake()->randomElement(['Persian', 'Maine Coon', 'Domestic', 'Angora']),
            default => null,
        };

        return [
            'owner_id'   => Owner::factory(),
            'name'       => fake()->firstName(),
            'species'    => $species,
            'breed'      => $breed,
            'gender'     => fake()->randomElement(['male', 'female']),
            'birth_date' => fake()->dateTimeBetween('-8 years', '-1 month')->format('Y-m-d'),
            'weight'     => fake()->randomFloat(2, 0.5, 40),
            'notes'      => null,
        ];
    }
}
