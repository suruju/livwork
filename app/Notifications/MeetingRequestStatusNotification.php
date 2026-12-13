<?php

namespace App\Notifications;

use App\Enums\MeetingRequestStatus;
use App\Models\MeetingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MeetingRequestStatusNotification extends Notification implements ShouldQueue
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
        $url = $this->meetingRequest->vacancy_id
            ? ($this->meetingRequest->status === MeetingRequestStatus::Scheduled
                ? route('employer.vacancies.candidates.index', [$this->meetingRequest->vacancy_id, 'tab' => 'scheduled'])
                : route('employer.vacancies.candidates.index', $this->meetingRequest->vacancy_id))
            : route('employer.dashboard');

        return (new MailMessage)
            ->subject(__('Meeting request update'))
            ->line($this->messageFor())
            ->action(__('View candidates'), $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->messageFor(),
            'status' => $this->meetingRequest->status->value,
            'meeting_request_id' => $this->meetingRequest->id,
            'vacancy_id' => $this->meetingRequest->vacancy_id,
            'company_id' => $this->meetingRequest->company_id,
        ];
    }

    private function messageFor(): string
    {
        $this->meetingRequest->loadMissing(['vacancy']);

        $role = $this->meetingRequest->vacancy?->title ?? __('a role');

        return match ($this->meetingRequest->status) {
            MeetingRequestStatus::Scheduled => __('The meeting request for :role has been scheduled. Shortlisted candidates are being notified.', ['role' => $role]),
            MeetingRequestStatus::Declined => __('The meeting request for :role was declined by the admin.', ['role' => $role]),
            MeetingRequestStatus::Pending => __('The meeting request for :role has been reopened.', ['role' => $role]),
        };
    }
}
