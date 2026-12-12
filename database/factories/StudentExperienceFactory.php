<?php

namespace Database\Factories;

use App\Models\StudentExperience;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentExperience>
 */
class StudentExperienceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-6 years', '-1 month');
        $isCurrent = fake()->boolean(25);

        return [
            'student_profile_id' => StudentProfile::factory(),
            'title' => fake()->jobTitle(),
            'company' => fake()->company(),
            'location' => fake()->city(),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $isCurrent ? null : fake()->dateTimeBetween($startDate, 'now')->format('Y-m-d'),
            'is_current' => $isCurrent,
            'description' => fake()->paragraph(),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }

    public function current(): static
    {
        return $this->state(fn (array $attributes): array => [
            'end_date' => null,
            'is_current' => true,
        ]);
    }
}
