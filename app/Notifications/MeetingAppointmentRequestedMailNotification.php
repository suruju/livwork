<?php

namespace App\Notifications;

use App\Models\MeetingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Mail companion to MeetingAppointmentRequestedNotification: the header-bell
// (database) notification stays synchronous so it exists immediately, while
// this mail-only notification is queued and can never delay or break it.
class MeetingAppointmentRequestedMailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public MeetingRequest $meetingRequest,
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
        return (new MailMessage)
            ->subject(__('Appointment request'))
            ->line($this->messageFor())
            ->action(__('View appointment request'), route('student.appointments.index'));
    }

    private function messageFor(): string
    {
        $this->meetingRequest->loadMissing(['vacancy', 'company']);

        return __('You have an appointment request for :role at :company.', [
            'role' => $this->meetingRequest->vacancy?->title ?? __('a role'),
            'company' => $this->meetingRequest->company?->name ?? __('an employer'),
        ]);
    }
}
