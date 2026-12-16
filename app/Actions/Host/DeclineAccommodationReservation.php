<?php

namespace App\Actions\Host;

use App\Actions\Admin\RefundAccommodationReservationPayment;
use App\Enums\AccommodationReservationPaymentStatus;
use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;
use Illuminate\Support\Facades\DB;

class DeclineAccommodationReservation
{
    public function __construct(private RefundAccommodationReservationPayment $refunder) {}

    /**
     * Decline a pending request and refund the held protection amount in
     * full. When the gateway refund cannot be executed automatically the
     * payment stays held for the admin queue (fail-closed).
     */
    public function handle(AccommodationReservation $reservation, ?string $hostResponse = null): AccommodationReservation
    {
        return DB::transaction(function () use ($reservation, $hostResponse): AccommodationReservation {
            $reservation->update([
                'status' => AccommodationReservationStatus::Declined,
                'host_response' => $hostResponse,
            ]);

            $payment = $reservation->payment()->first();

            if ($payment !== null && $payment->isHeld()) {
                $reference = $this->refunder->refund($payment, $payment->amount_minor);

                if ($reference !== null) {
                    $payment->update([
                        'status' => AccommodationReservationPaymentStatus::Refunded,
                        'refund_reference' => $reference,
                        'refunded_at' => now(),
                    ]);
                }
            }

            return $reservation->refresh();
        });
    }
}
