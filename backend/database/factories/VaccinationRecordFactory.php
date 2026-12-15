<?php

namespace Database\Factories;

use App\Models\Pet;
use App\Models\User;
use App\Models\VaccinationRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VaccinationRecord>
 */
class VaccinationRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $administeredAt = fake()->dateTimeBetween('-6 months', 'now');
        $nextDueDate = (clone $administeredAt)->modify('+1 year');

        return [
            'pet_id' => Pet::factory(),
            'doctor_id' => User::factory()->doctor(),
            'medical_record_id' => null,
            'vaccine_name' => fake()->randomElement(['Rabies', 'Tricat (FVRCP)', 'DHPPiL', 'Bordetella']),
            'administered_at' => $administeredAt->format('Y-m-d'),
            'next_due_date' => $nextDueDate->format('Y-m-d'),
            'batch_number' => strtoupper(fake()->bothify('VAC-####-??')),
            'notes' => fake()->boolean(60) ? fake()->sentence(6) : null,
        ];
    }
}
