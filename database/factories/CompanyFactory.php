<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->employer(),
            'name' => fake()->company(),
            'website' => fake()->url(),
            'industry' => fake()->randomElement(['Technology', 'Retail', 'Hospitality', 'Healthcare', 'Education', 'Finance']),
            'company_size' => fake()->randomElement(array_keys(config('livwork.company_sizes'))),
            'description' => fake()->paragraph(),
            'city' => fake()->city(),
            'country' => fake()->country(),
        ];
    }
}
