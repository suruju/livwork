<?php

namespace Database\Factories;

use App\Enums\StudyLevel;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentProfile>
 */
class StudentProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $budgetMin = fake()->numberBetween(400, 900);
        $salaryMin = fake()->numberBetween(2000, 6000);
        $currency = fake()->randomElement(['GBP', 'EUR', 'USD']);

        return [
            'user_id' => User::factory()->student(),
            'phone' => fake()->phoneNumber(),
            'headline' => fake()->jobTitle(),
            'summary' => fake()->paragraph(),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'nationality' => fake()->country(),
            'arrival_date' => fake()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'study_level' => fake()->randomElement(StudyLevel::cases()),
            'institution' => fake()->company().' University',
            'field_of_study' => fake()->randomElement(['Computer Science', 'Business', 'Engineering', 'Design']),
            'graduation_date' => fake()->dateTimeBetween('+1 year', '+5 years')->format('Y-m-d'),
            'budget_min' => $budgetMin,
            'budget_max' => $budgetMin + fake()->numberBetween(100, 600),
            'currency' => $currency,
            'expected_salary_min' => $salaryMin,
            'expected_salary_max' => $salaryMin + fake()->numberBetween(500, 3000),
            'expected_salary_currency' => $currency,
            'preferred_city' => fake()->city(),
            'linkedin_url' => fake()->url(),
            'portfolio_url' => fake()->url(),
            'avatar_path' => null,
            'resume_path' => null,
            'resume_original_name' => null,
        ];
    }

    public function complete(): static
    {
        return $this->state(fn (array $attributes): array => [
            'avatar_path' => 'student-avatars/avatar.jpg',
            'resume_path' => 'student-resumes/resume.pdf',
            'resume_original_name' => 'resume.pdf',
        ]);
    }
}
