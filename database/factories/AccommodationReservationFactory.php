<?php

namespace Database\Factories;

use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;
use App\Models\Property;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccommodationReservation>
 */
class AccommodationReservationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $checkIn = now()->addWeeks(2)->startOfDay();

        return [
            'property_id' => Property::factory(),
            'student_profile_id' => StudentProfile::factory(),
            'user_id' => User::factory()->student(),
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => $checkIn->copy()->addMonths(2)->format('Y-m-d'),
            'guests' => 1,
            'message' => 'I would love to stay here.',
            'host_response' => null,
            'status' => AccommodationReservationStatus::Pending,
            'confirmed_at' => null,
            'cancelled_at' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccommodationReservationStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }
}
