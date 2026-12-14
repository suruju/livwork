<?php

namespace App\Notifications;

use App\Models\AccommodationReservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Intentionally NOT queued and database-only: the host header-bell entry
// must exist immediately. Email companions arrive with Stage 3.
class AccommodationReservationCancelledNotification extends Notification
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
        $this->reservation->loadMissing(['property', 'studentProfile.user']);

        return [
            'message' => __(':student cancelled their reservation request for :title.', [
                'student' => $this->reservation->studentProfile?->user?->name ?? __('A student'),
                'title' => $this->reservation->property?->title ?? __('a home'),
            ]),
            'accommodation_reservation_id' => $this->reservation->id,
            'property_id' => $this->reservation->property_id,
        ];
    }
}
