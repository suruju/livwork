<?php

namespace App\Notifications;

use App\Models\AccommodationReservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Intentionally NOT queued and database-only: the student header-bell
// entry must exist immediately. Email companions arrive with Stage 3.
class AccommodationReservationConfirmedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public AccommodationReservation $reservation,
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
        $this->reservation->loadMissing('property');

        return [
            'message' => __('Your reservation for :title was confirmed for :from to :to.', [
                'title' => $this->reservation->property?->title ?? __('a home'),
                'from' => $this->reservation->check_in->format('j M Y'),
                'to' => $this->reservation->check_out->format('j M Y'),
            ]),
            'accommodation_reservation_id' => $this->reservation->id,
            'property_id' => $this->reservation->property_id,
        ];
    }
}
