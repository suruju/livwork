<?php

namespace Database\Factories;

use App\Models\StudentEducation;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentEducation>
 */
class StudentEducationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-8 years', '-1 year');
        $isCurrent = fake()->boolean(20);

        return [
            'student_profile_id' => StudentProfile::factory(),
            'institution' => fake()->company().' University',
            'degree' => fake()->randomElement(['BSc', 'BA', 'MSc', 'MBA']).' '.fake()->word(),
            'field_of_study' => fake()->randomElement(['Computer Science', 'Business', 'Engineering', 'Design']),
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
