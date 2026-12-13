<?php

namespace App\Notifications;

use App\Models\MeetingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MeetingRequestSubmittedNotification extends Notification implements ShouldQueue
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
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('New meeting request'))
            ->line($this->messageFor())
            ->action(__('View meeting request'), route('admin.meeting-requests.show', $this->meetingRequest));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->messageFor(),
            'meeting_request_id' => $this->meetingRequest->id,
            'vacancy_id' => $this->meetingRequest->vacancy_id,
            'company_id' => $this->meetingRequest->company_id,
            'requested_by' => $this->meetingRequest->requested_by,
        ];
    }

    private function messageFor(): string
    {
        $this->meetingRequest->loadMissing(['vacancy', 'company']);

        return __(':company requested a meeting with shortlisted candidates for :role.', [
            'company' => $this->meetingRequest->company?->name ?? __('An employer'),
            'role' => $this->meetingRequest->vacancy?->title ?? __('a role'),
        ]);
    }
}
