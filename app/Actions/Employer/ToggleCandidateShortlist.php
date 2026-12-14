<?php

namespace App\Actions\Employer;

use App\Enums\MeetingRequestStatus;
use App\Models\JobMatch;
use App\Models\MeetingRequest;
use App\Models\User;
use App\Notifications\CandidateShortlistedNotification;
use Illuminate\Support\Facades\Notification;

class ToggleCandidateShortlist
{
    public function handle(JobMatch $match): bool
    {
        // Once the candidate has paid the interview deposit they are locked
        // onto the shortlist: the employer can no longer remove them.
        if ($match->isShortlisted() && $match->hasCompletedAppointmentPayment()) {
            abort(403);
        }

        $isShortlisted = ! $match->isShortlisted();

        $match->update([
            'shortlisted_at' => $isShortlisted ? now() : null,
        ]);

        if ($isShortlisted) {
            $this->notifyAdminsOfShortlisting($match);
        }

        return $isShortlisted;
    }

    private function notifyAdminsOfShortlisting(JobMatch $match): void
    {
        // Only notify when the vacancy already has a scheduled meeting
        // request: the admin then needs to know a new candidate was
        // shortlisted so they can notify them. Before that point the
        // meeting-request notification itself covers the admin.
        $meetingRequest = MeetingRequest::query()
            ->where('vacancy_id', $match->vacancy_id)
            ->where('status', MeetingRequestStatus::Scheduled)
            ->latest('id')
            ->first();

        if ($meetingRequest === null) {
            return;
        }

        $admins = User::query()->adminsWithSegment('meeting_requests')->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new CandidateShortlistedNotification($match, $meetingRequest));
        }
    }
}
