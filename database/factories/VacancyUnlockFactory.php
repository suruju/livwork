<?php

namespace Database\Factories;

use App\Enums\VacancyUnlockStatus;
use App\Models\Company;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VacancyUnlock>
 */
class VacancyUnlockFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vacancy_id' => Vacancy::factory(),
            'company_id' => Company::factory(),
            'status' => VacancyUnlockStatus::Pending,
            'amount' => 2900,
            'currency' => 'GBP',
            'payment_reference' => null,
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VacancyUnlockStatus::Paid,
            'payment_reference' => 'mock_'.Str::uuid(),
            'paid_at' => now(),
        ]);
    }
}
