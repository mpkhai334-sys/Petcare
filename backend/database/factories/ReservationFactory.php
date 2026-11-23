<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => null,
            'room_id'    => Room::factory(),
            'start_at'   => now()->addHour(),
            'end_at'     => now()->addHours(2),
            'status'     => 'reserved',
            'notes'      => null,
        ];
    }
}
