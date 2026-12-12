<?php

namespace Database\Factories;

use App\Enums\MeetingRequestStatus;
use App\Models\Company;
use App\Models\MeetingRequest;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeetingRequest>
 */
class MeetingRequestFactory extends Factory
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
            'requested_by' => User::factory()->employer(),
            'status' => MeetingRequestStatus::Pending,
            'scheduled_at' => null,
        ];
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MeetingRequestStatus::Scheduled,
            'scheduled_at' => now()->addDay(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => MeetingRequestStatus::Declined,
            'scheduled_at' => null,
        ]);
    }
}
