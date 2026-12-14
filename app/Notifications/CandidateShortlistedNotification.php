<?php

namespace App\Notifications;

use App\Models\JobMatch;
use App\Models\MeetingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Intentionally NOT queued and database-only (no mail): the header bell
// entry must exist immediately, without depending on a queue worker.
class CandidateShortlistedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public JobMatch $jobMatch,
        public MeetingRequest $meetingRequest,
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
        $this->jobMatch->loadMissing(['vacancy.company', 'studentProfile.user']);

        return [
            'message' => __(':company shortlisted :candidate for :role.', [
                'company' => $this->jobMatch->vacancy?->company?->name ?? __('An employer'),
                'candidate' => $this->jobMatch->studentProfile?->user?->name ?? __('a candidate'),
                'role' => $this->jobMatch->vacancy?->title ?? __('a role'),
            ]),
            'meeting_request_id' => $this->meetingRequest->id,
            'vacancy_id' => $this->jobMatch->vacancy_id,
            'student_profile_id' => $this->jobMatch->student_profile_id,
            'company_id' => $this->jobMatch->vacancy?->company_id,
        ];
    }
}
