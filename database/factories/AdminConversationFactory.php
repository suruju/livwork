<?php

namespace Database\Factories;

use App\Models\AdminConversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminConversation>
 */
class AdminConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'last_message_at' => null,
            'admin_last_read_at' => null,
            'user_last_read_at' => null,
        ];
    }
}
