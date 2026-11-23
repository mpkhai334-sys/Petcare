<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        $pet = Pet::factory()->create();

        return [
            'code'         => 'BK-' . now()->format('Ymd') . '-' . fake()->unique()->numerify('####'),
            'pet_id'       => $pet->id,
            'owner_id'     => $pet->owner_id,
            'service_id'   => Service::factory(),
            'doctor_id'    => User::factory()->doctor(),
            'booking_date' => now()->format('Y-m-d'),
            'start_time'   => '09:00:00',
            'end_time'     => '09:30:00',
            'status'       => 'pending',
            'complaint'    => fake()->sentence(5),
            'notes'        => null,
            'created_by'   => User::factory()->admin(),
        ];
    }
}
