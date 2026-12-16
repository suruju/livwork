<?php

namespace App\Actions\Student;

use App\Actions\Admin\RefundAccommodationReservationPayment;
use App\Enums\AccommodationReservationPaymentStatus;
use App\Enums\AccommodationReservationStatus;
use App\Enums\CancellationPolicy;
use App\Models\AccommodationReservation;
use Illuminate\Support\Facades\DB;

class CancelAccommodationReservation
{
    public function __construct(private RefundAccommodationReservationPayment $refunder) {}

    /**
     * Cancel and settle any held protection payment. Pending requests
     * always refund in full; confirmed ones follow the listing's
     * cancellation policy (flexible 100%, moderate 50%, strict 0%) unless
     * $forceFullRefund is set (owner-requested cancellation confirmed by
     * the seeker through an admin — the seeker must not lose the deposit
     * for a cancellation they did not initiate). Gateway refunds that
     * cannot execute leave the payment untouched for the admin queue
     * (fail-closed).
     */
    public function handle(AccommodationReservation $reservation, bool $forceFullRefund = false): AccommodationReservation
    {
        return DB::transaction(function () use ($reservation, $forceFullRefund): AccommodationReservation {
            $wasConfirmed = $reservation->isConfirmed();

            $reservation->update([
                'status' => AccommodationReservationStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $payment = $reservation->payment()->first();

            if ($payment === null || ! in_array($payment->status, [
                AccommodationReservationPaymentStatus::Held,
                AccommodationReservationPaymentStatus::Confirmed,
            ], true)) {
                return $reservation->refresh();
            }

            $refundAmount = $forceFullRefund || ! $wasConfirmed
                ? $payment->amount_minor
                : $this->refundAmountForConfirmed($reservation, $payment->amount_minor);

            if ($refundAmount <= 0) {
                $payment->update([
                    'status' => AccommodationReservationPaymentStatus::Forfeited,
                    'forfeited_at' => now(),
                ]);

                return $reservation->refresh();
            }

            $reference = $this->refunder->refund($payment, $refundAmount);

            if ($reference !== null) {
                $payment->update([
                    'status' => $refundAmount >= $payment->amount_minor
                        ? AccommodationReservationPaymentStatus::Refunded
                        : AccommodationReservationPaymentStatus::PartiallyRefunded,
                    'refund_reference' => $reference,
                    'refunded_at' => now(),
                ]);
            }

            return $reservation->refresh();
        });
    }

    private function refundAmountForConfirmed(AccommodationReservation $reservation, int $amountMinor): int
    {
        $policy = $reservation->property?->cancellation_policy;

        return match ($policy) {
            CancellationPolicy::Flexible => $amountMinor,
            CancellationPolicy::Moderate => (int) round($amountMinor / 2),
            CancellationPolicy::Strict => 0,
            default => $amountMinor,
        };
    }
}
