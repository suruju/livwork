<?php

namespace App\Notifications;

use App\Models\AccommodationReservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Database-only and synchronous (bell-first pattern) for every step of
// the owner-requested cancellation workflow: host request -> admin review
// -> seeker confirmation -> cancellation/rejection.
class AccommodationReservationCancellationNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $kind  One of: requested (to admins), seeker_confirmation (to student), confirmed, rejected.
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
            'requested' => __('The property owner requested cancellation of the confirmed reservation for :title and gave a reason for admin review.', ['title' => $title]),
            'seeker_confirmation' => __('The property owner asked to cancel your confirmed reservation for :title. Please confirm or reject the cancellation.', ['title' => $title]),
            'cancelled' => __('The reservation for :title has been cancelled and the Reserved status has been removed from the listing.', ['title' => $title]),
            'confirmed' => __('The confirmed reservation for :title was cancelled after seeker confirmation. The Reserved status has been removed.', ['title' => $title]),
            'rejected' => __('Cancellation request rejected for :title. Admin note: :note The reservation remains confirmed.', [
                'title' => $title,
                'note' => filled($this->reservation->cancellation_admin_note) ? $this->reservation->cancellation_admin_note : __('No note provided.'),
            ]),
            default => __('The cancellation request for :title was updated.', ['title' => $title]),
        };

        return [
            'message' => $message,
            'accommodation_reservation_id' => $this->reservation->id,
            'property_id' => $this->reservation->property_id,
        ];
    }
}
