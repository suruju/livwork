<?php

namespace App\Notifications;

use App\Models\AccommodationReservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Database-only and synchronous (bell-first pattern): payment lifecycle
// entries must appear in the header bell immediately. Mail companions for
// reservation payments are sent as queued mail-only notifications where
// the existing appointment pattern applies.
class AccommodationReservationPaymentUpdatedNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $kind  One of: arrived, disputed, released, refunded.
     */
    public function __construct(
        public AccommodationReservation $reservation,
        public string $kind,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->reservation->loadMissing(['property']);

        $title = $this->reservation->property?->title ?? __('a home');

        $message = match ($this->kind) {
            'arrived' => __('The student confirmed arrival for :title. The protection release is awaiting admin review.', ['title' => $title]),
            'disputed' => __('The student reported a problem with :title after arrival. The protection amount is frozen pending admin review.', ['title' => $title]),
            'released' => __('The protection amount for :title was released to the property owner after arrival was confirmed.', ['title' => $title]),
            'refunded' => __('The protection amount for :title was refunded.', ['title' => $title]),
            default => __('The protection payment for :title was updated.', ['title' => $title]),
        };

        return [
            'message' => $message,
            'accommodation_reservation_id' => $this->reservation->id,
            'property_id' => $this->reservation->property_id,
        ];
    }
}
