<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\StudentProfile;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vacancy_id' => Vacancy::factory()->published(),
            'student_profile_id' => StudentProfile::factory(),
            'status' => ApplicationStatus::Submitted,
            'cover_letter' => fake()->paragraph(),
            'status_updated_at' => null,
        ];
    }

    public function reviewed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Reviewed,
            'status_updated_at' => now(),
        ]);
    }

    public function shortlisted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Shortlisted,
            'status_updated_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Rejected,
            'status_updated_at' => now(),
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApplicationStatus::Withdrawn,
            'status_updated_at' => now(),
        ]);
    }
}
