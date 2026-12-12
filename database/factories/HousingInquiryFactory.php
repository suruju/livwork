<?php

namespace Database\Factories;

use App\Enums\HousingInquiryStatus;
use App\Models\HousingInquiry;
use App\Models\Property;
use App\Models\StudentProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HousingInquiry>
 */
class HousingInquiryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory()->published(),
            'student_profile_id' => StudentProfile::factory(),
            'status' => HousingInquiryStatus::Pending,
            'message' => fake()->paragraph(),
            'move_in_date' => fake()->dateTimeBetween('+1 week', '+6 months')->format('Y-m-d'),
            'stay_months' => fake()->numberBetween(1, 12),
            'guests' => 1,
            'host_response' => null,
            'status_updated_at' => now(),
        ];
    }

    public function reviewing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => HousingInquiryStatus::Reviewing,
            'status_updated_at' => now(),
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => HousingInquiryStatus::Accepted,
            'host_response' => fake()->paragraph(),
            'status_updated_at' => now(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => HousingInquiryStatus::Declined,
            'host_response' => fake()->paragraph(),
            'status_updated_at' => now(),
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => HousingInquiryStatus::Withdrawn,
            'status_updated_at' => now(),
        ]);
    }
}
