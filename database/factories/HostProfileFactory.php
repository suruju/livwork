<?php

namespace Database\Factories;

use App\Models\HostProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HostProfile>
 */
class HostProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->verifiedHost(),
            'phone' => fake()->phoneNumber(),
            'bio' => fake()->paragraph(),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'languages' => fake()->randomElements(['English', 'Spanish', 'French', 'Mandarin'], 2),
        ];
    }
}
