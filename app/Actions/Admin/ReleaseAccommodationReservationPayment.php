<?php

namespace App\Actions\Admin;

use App\Enums\AccommodationReservationPaymentStatus;
use App\Models\AccommodationReservationPayment;
use App\Models\User;
use App\Notifications\AccommodationReservationPaymentUpdatedNotification;
use Illuminate\Support\Facades\DB;

class ReleaseAccommodationReservationPayment
{
    public function __construct(private RefundAccommodationReservationPayment $refunder) {}

    /**
     * Release a protection payment after the student has arrived (or after
     * a dispute an admin resolves in the owner's favour): the owner's
     * release amount is paid out (requires the admin's external-payment
     * confirmation — there is no automated payout rail here) and any
     * remainder is refunded to the student through the gateway. Demo
     * payments need no confirmation. Returns the student refund reference
     * ('' when there is no remainder) or null when the release could not
     * be executed — in which case nothing is updated.
     */
    public function handle(AccommodationReservationPayment $payment, User $actor, bool $externalConfirmation = false): ?string
    {
        abort_unless(in_array($payment->status, [
            AccommodationReservationPaymentStatus::ArrivalReported,
            AccommodationReservationPaymentStatus::Disputed,
        ], true), 422);

        if ($payment->gateway_mode !== 'demo' && ! $externalConfirmation) {
            return null;
        }

        return DB::transaction(function () use ($payment, $actor, $externalConfirmation): ?string {
            $locked = AccommodationReservationPayment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $remainder = $locked->studentRemainderMinor();
            $refundReference = '';

            if ($remainder > 0) {
                $refundReference = $this->refunder->refund($locked, $remainder, $externalConfirmation);

                if ($refundReference === null) {
                    return null;
                }
            }

            $locked->update([
                'status' => AccommodationReservationPaymentStatus::Released,
                'released_at' => now(),
                'released_by' => $actor->id,
                'refund_reference' => $refundReference !== '' ? $refundReference : $locked->refund_reference,
                'refunded_at' => $remainder > 0 ? now() : $locked->refunded_at,
                'refunded_by' => $remainder > 0 ? $actor->id : $locked->refunded_by,
            ]);

            $payment->forceFill($locked->only([
                'status', 'released_at', 'released_by', 'refund_reference', 'refunded_at', 'refunded_by',
            ]));

            $reservation = $locked->reservation()->with('property.hostProfile.user', 'user')->first();

            if ($reservation !== null) {
                $reservation->user?->notify(new AccommodationReservationPaymentUpdatedNotification($reservation, 'released'));
                $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationPaymentUpdatedNotification($reservation, 'released'));
            }

            return $refundReference;
        });
    }
}
