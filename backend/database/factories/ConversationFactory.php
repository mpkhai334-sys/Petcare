<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\Owner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id'        => Owner::factory(),
            'doctor_id'       => User::factory()->doctor(),
            'subject'         => fake()->sentence(4),
            'status'          => 'open',
            'last_message_at' => now(),
        ];
    }
}
