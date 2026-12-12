<?php

namespace Database\Factories;

use App\Enums\AppointmentPaymentStatus;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AppointmentPayment>
 */
class AppointmentPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'meeting_request_id' => MeetingRequest::factory(),
            'vacancy_id' => Vacancy::factory(),
            'company_id' => Company::factory(),
            'student_profile_id' => StudentProfile::factory(),
            'user_id' => User::factory()->student(),
            'notification_id' => (string) Str::uuid(),
            'amount_minor' => 10000,
            'refundable_minor' => 6500,
            'non_refundable_minor' => 3500,
            'currency' => 'USD',
            'gateway' => 'paypal',
            'gateway_mode' => 'sandbox',
            'status' => AppointmentPaymentStatus::Pending,
            'interview_status' => 'pending',
            'gateway_reference' => null,
            'prn' => null,
            'scheduled_for' => now()->addDays(3),
            'agreed_to_terms_at' => now(),
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AppointmentPaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
