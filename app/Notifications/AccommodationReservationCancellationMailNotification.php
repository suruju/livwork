<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\AccommodationReservation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Mail companion to the synchronous database (bell) cancellation
// notifications: queued and mail-only, so a slow/failing mail queue can
// never delay or break the bell entries. Kinds: 'cancelled' (sent to both
// the seeker and the property owner) and 'rejected' (sent to the property
// owner only, including the admin note).
class AccommodationReservationCancellationMailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $kind  One of: cancelled, rejected.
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
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->reservation->loadMissing(['property', 'studentProfile.user', 'payment']);

        $title = $this->reservation->property?->title ?? __('a home');
        $dates = __(':from to :to', [
            'from' => $this->reservation->check_in?->format('j M Y') ?? '—',
            'to' => $this->reservation->check_out?->format('j M Y') ?? '—',
        ]);

        $mail = (new MailMessage)
            ->subject($this->kind === 'rejected' ? __('Cancellation request rejected') : __('Reservation cancelled'));

        if ($this->kind === 'rejected') {
            $mail->line(__('Status: Cancellation request rejected.'))
                ->line(__('Admin note: :note', ['note' => filled($this->reservation->cancellation_admin_note) ? $this->reservation->cancellation_admin_note : __('No note provided.')]))
                ->line(__('Your confirmed reservation for :title (:dates) remains in place and its Reserved status is unchanged.', ['title' => $title, 'dates' => $dates]));
        } else {
            $mail->line(__('Status: Reservation cancelled.'))
                ->line(__('The confirmed reservation for :title (:dates) has been cancelled and the Reserved status has been removed from the listing.', ['title' => $title, 'dates' => $dates]));

            if ($this->reservation->payment && $this->reservation->payment->refunded_at) {
                $mail->line(__('Protection deposit refund: :amount (:reference)', [
                    'amount' => $this->reservation->payment->amountLabel(),
                    'reference' => $this->reservation->payment->refund_reference ?? __('processing'),
                ]));
            }
        }

        return $mail->action(__('View reservation'), $this->actionUrl($notifiable));
    }

    private function actionUrl(object $notifiable): string
    {
        if ($notifiable instanceof User && $notifiable->role === UserRole::Host) {
            return route('host.reservations.show', $this->reservation);
        }

        if ($notifiable instanceof User && $notifiable->role === UserRole::Admin) {
            return route('admin.reservation-cancellations.index');
        }

        return route('student.accommodation-reservations.show', $this->reservation);
    }
}
