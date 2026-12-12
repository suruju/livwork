<?php

namespace App\Actions\Student;

use App\Enums\AppointmentPaymentStatus;
use App\Models\AppointmentPayment;
use App\Models\MeetingRequest;
use App\Models\User;
use App\Services\Payments\AppointmentDepositPricing;
use Carbon\CarbonInterface;
use Illuminate\Notifications\DatabaseNotification;

class CreateAppointmentPayment
{
    public function __construct(private AppointmentDepositPricing $pricing) {}

    public function handle(
        User $user,
        DatabaseNotification $notification,
        MeetingRequest $meetingRequest,
        string $gateway,
        string $gatewayMode,
        CarbonInterface $scheduledFor,
    ): AppointmentPayment {
        $profile = $user->studentProfile()->firstOrFail();

        $amountMinor = $this->pricing->amountMinor();
        $refundableMinor = $this->pricing->refundableMinor();

        $payment = AppointmentPayment::query()
            ->where('meeting_request_id', $meetingRequest->id)
            ->where('student_profile_id', $profile->id)
            ->first();

        $attributes = [
            'meeting_request_id' => $meetingRequest->id,
            'vacancy_id' => $meetingRequest->vacancy_id,
            'company_id' => $meetingRequest->company_id,
            'student_profile_id' => $profile->id,
            'user_id' => $user->id,
            'notification_id' => $notification->id,
            'amount_minor' => $amountMinor,
            'refundable_minor' => $refundableMinor,
            'non_refundable_minor' => $amountMinor - $refundableMinor,
            'currency' => $this->pricing->currency(),
            'gateway' => $gateway,
            'gateway_mode' => $gatewayMode,
            'status' => AppointmentPaymentStatus::Pending,
            'scheduled_for' => $scheduledFor,
            'agreed_to_terms_at' => now(),
            'paid_at' => null,
        ];

        if ($payment === null) {
            return AppointmentPayment::query()->create($attributes);
        }

        abort_if($payment->isPaid(), 409);

        $payment->update($attributes);

        return $payment->fresh();
    }
}
