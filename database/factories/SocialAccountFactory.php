<?php

namespace Database\Factories;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SocialAccount>
 */
class SocialAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'provider' => 'google',
            'provider_id' => (string) fake()->unique()->numberBetween(100000000, 999999999),
            'email' => fake()->safeEmail(),
            'avatar' => null,
        ];
    }
}
