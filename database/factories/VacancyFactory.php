<?php

namespace Database\Factories;

use App\Enums\EmploymentType;
use App\Enums\ExperienceLevel;
use App\Enums\SalaryPeriod;
use App\Enums\StudyLevel;
use App\Enums\VacancyStatus;
use App\Enums\WorkplaceType;
use App\Models\Company;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vacancy>
 */
class VacancyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->jobTitle();
        $salaryMin = fake()->numberBetween(18000, 45000);

        return [
            'company_id' => Company::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1000, 999999),
            'summary' => fake()->sentence(18),
            'description' => fake()->paragraphs(3, true),
            'responsibilities' => fake()->paragraphs(2, true),
            'requirements' => fake()->paragraphs(2, true),
            'benefits' => fake()->paragraph(),
            'application_url' => null,
            'employment_type' => fake()->randomElement(EmploymentType::cases()),
            'workplace_type' => fake()->randomElement(WorkplaceType::cases()),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'salary_min' => $salaryMin,
            'salary_max' => $salaryMin + fake()->numberBetween(2000, 20000),
            'salary_currency' => fake()->randomElement(['GBP', 'EUR', 'USD']),
            'salary_period' => fake()->randomElement(SalaryPeriod::cases()),
            'hours_per_week' => fake()->randomElement([16, 20, 25, 30, 37, 40]),
            'start_date' => fake()->dateTimeBetween('+2 weeks', '+4 months')->format('Y-m-d'),
            'application_deadline' => fake()->dateTimeBetween('+1 month', '+3 months')->format('Y-m-d'),
            'positions_available' => fake()->numberBetween(1, 4),
            'required_skills' => fake()->randomElements(['Communication', 'Customer service', 'Teamwork', 'Microsoft Office', 'Problem solving'], 3),
            'preferred_skills' => fake()->randomElements(['Driving licence', 'Excel', 'Salesforce', 'Design', 'Data analysis'], 2),
            'min_study_level' => fake()->randomElement(StudyLevel::cases()),
            'experience_level' => fake()->randomElement(ExperienceLevel::cases()),
            'status' => VacancyStatus::Draft,
            'published_at' => null,
            'closed_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VacancyStatus::Published,
            'published_at' => now(),
            'closed_at' => null,
            'application_deadline' => now()->addMonth()->toDateString(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VacancyStatus::Closed,
            'published_at' => now()->subMonth(),
            'closed_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VacancyStatus::Published,
            'published_at' => now()->subMonths(2),
            'closed_at' => null,
            'application_deadline' => now()->subDay()->toDateString(),
        ]);
    }
}
