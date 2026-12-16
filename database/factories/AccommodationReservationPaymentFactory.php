<?php

namespace Database\Factories;

use App\Enums\AccommodationReservationPaymentStatus;
use App\Models\AccommodationReservation;
use App\Models\AccommodationReservationPayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccommodationReservationPayment>
 */
class AccommodationReservationPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'accommodation_reservation_id' => AccommodationReservation::factory(),
            'user_id' => User::factory()->student(),
            'amount_minor' => 15000,
            'host_release_minor' => 15000,
            'currency' => 'USD',
            'gateway' => 'paypal',
            'gateway_mode' => 'sandbox',
            'status' => AccommodationReservationPaymentStatus::PendingCheckout,
            'expires_at' => now()->addHours(72),
        ];
    }

    public function held(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccommodationReservationPaymentStatus::Held,
            'paid_at' => now(),
        ]);
    }
}
