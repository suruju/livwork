<?php

namespace App\Notifications;

use App\Models\MeetingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Intentionally NOT queued: this notification is database-only (no mail),
// and the appointment flow (admin duplicate-notify guard, the student's
// Pending appointments list) depends on its row existing immediately.
class MeetingAppointmentRequestedNotification extends Notification
{
    use Queueable;

    public function __construct(public MeetingRequest $meetingRequest) {}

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
        $this->meetingRequest->loadMissing(['vacancy.company']);

        return [
            'message' => __('You have an appointment request for :role at :company.', [
                'role' => $this->meetingRequest->vacancy?->title ?? __('a role'),
                'company' => $this->meetingRequest->company?->name ?? __('an employer'),
            ]),
            'meeting_request_id' => $this->meetingRequest->id,
            'vacancy_id' => $this->meetingRequest->vacancy_id,
            'company_id' => $this->meetingRequest->company_id,
        ];
    }
}
