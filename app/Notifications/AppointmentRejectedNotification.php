<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\MeetingRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public MeetingRequest $meetingRequest,
        public User $candidate,
        public ?string $reason,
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
        $url = $notifiable instanceof User && $notifiable->role === UserRole::Admin
            ? route('admin.meeting-requests.show', $this->meetingRequest)
            : ($this->meetingRequest->vacancy_id
                ? route('employer.vacancies.candidates.index', $this->meetingRequest->vacancy_id)
                : url('/'));

        $mail = (new MailMessage)
            ->subject(__('Appointment rejected by candidate'))
            ->line($this->messageFor($notifiable));

        if (filled($this->reason)) {
            $mail->line(__('Reason: :reason', ['reason' => $this->reason]));
        }

        return $mail->action(__('View appointments'), $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->messageFor($notifiable),
            'meeting_request_id' => $this->meetingRequest->id,
            'vacancy_id' => $this->meetingRequest->vacancy_id,
            'company_id' => $this->meetingRequest->company_id,
            'candidate_id' => $this->candidate->id,
            'reason' => $this->reason,
        ];
    }

    private function messageFor(object $notifiable): string
    {
        $this->meetingRequest->loadMissing(['vacancy', 'company']);

        return __(':candidate rejected the interview appointment for :role at :company.', [
            'candidate' => $this->candidate->name,
            'role' => $this->meetingRequest->vacancy?->title ?? __('a role'),
            'company' => $this->meetingRequest->company?->name ?? __('an employer'),
        ]);
    }
}
