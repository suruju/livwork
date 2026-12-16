<?php

namespace App\Console\Commands;

use App\Actions\Admin\RefundAccommodationReservationPayment;
use App\Enums\AccommodationReservationPaymentStatus;
use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;
use App\Notifications\AccommodationReservationCancellationMailNotification;
use App\Notifications\AccommodationReservationCancellationNotification;
use App\Notifications\AccommodationReservationCancelledNotification;
use App\Notifications\AccommodationReservationPaymentUpdatedNotification;
use App\Services\Payments\AccommodationReservePricing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingAccommodationReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'accommodation-reservations:expire-pending';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire pending reservation requests past the host confirmation window and refund held protection deposits';

    public function handle(AccommodationReservePricing $pricing, RefundAccommodationReservationPayment $refunder): int
    {
        $cutoff = now()->subHours($pricing->hostConfirmWindowHours());

        AccommodationReservation::query()
            ->with(['payment', 'property.hostProfile.user', 'user'])
            ->where('status', AccommodationReservationStatus::Pending)
            ->where('created_at', '<=', $cutoff)
            ->chunkById(100, function ($reservations) use ($refunder): void {
                foreach ($reservations as $reservation) {
                    DB::transaction(function () use ($reservation, $refunder): void {
                        $reservation->update([
                            'status' => AccommodationReservationStatus::Cancelled,
                            'cancelled_at' => now(),
                            'host_response' => __('This request expired because the host did not confirm it in time.'),
                        ]);

                        $payment = $reservation->payment;

                        if ($payment !== null && $payment->isHeld()) {
                            $reference = $refunder->refund($payment, $payment->amount_minor);

                            if ($reference !== null) {
                                $payment->update([
                                    'status' => AccommodationReservationPaymentStatus::Refunded,
                                    'refund_reference' => $reference,
                                    'refunded_at' => now(),
                                ]);

                                $reservation->user?->notify(new AccommodationReservationPaymentUpdatedNotification($reservation, 'refunded'));
                            }
                        }

                        $reservation->loadMissing(['property.hostProfile.user', 'user']);

                        // Cancelled (expired): bell + email to BOTH parties.
                        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancelledNotification($reservation));
                        $reservation->property?->hostProfile?->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'cancelled'));
                        $reservation->user?->notify(new AccommodationReservationCancellationNotification($reservation, 'cancelled'));
                        $reservation->user?->notify(new AccommodationReservationCancellationMailNotification($reservation, 'cancelled'));
                    });
                }
            });

        return self::SUCCESS;
    }
}
