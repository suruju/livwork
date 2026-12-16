<?php

namespace App\Actions\Student;

use App\Enums\AccommodationReservationPaymentStatus;
use App\Models\AccommodationReservationPayment;
use App\Notifications\AccommodationReservationRequestedNotification;
use Illuminate\Support\Facades\DB;

class CompleteAccommodationReservationPayment
{
    /**
     * Mark a pending-checkout protection payment as held after server-side
     * gateway confirmation (capture verification, Fonepay inquiry, webhook
     * or demo approval). Idempotent under row lock; the host is notified
     * of the reservation request only once the deposit is actually held.
     */
    public function handle(AccommodationReservationPayment $payment, ?string $reference, ?string $captureReference = null): bool
    {
        return DB::transaction(function () use ($payment, $reference, $captureReference): bool {
            $locked = AccommodationReservationPayment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPendingCheckout()) {
                return false;
            }

            $locked->update([
                'status' => AccommodationReservationPaymentStatus::Held,
                'gateway_reference' => $reference ?? $locked->gateway_reference,
                'capture_reference' => $captureReference ?? $locked->capture_reference,
                'paid_at' => now(),
            ]);

            $payment->forceFill([
                'status' => $locked->status,
                'gateway_reference' => $locked->gateway_reference,
                'capture_reference' => $locked->capture_reference,
                'paid_at' => $locked->paid_at,
            ]);

            $reservation = $locked->reservation()->with('property.hostProfile.user')->first();

            if ($host = $reservation?->property?->hostProfile?->user) {
                $host->notify(new AccommodationReservationRequestedNotification($reservation));
            }

            return true;
        });
    }
}
