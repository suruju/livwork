<?php

namespace App\Actions\Employer;

use App\Enums\MeetingRequestStatus;
use App\Models\MeetingRequest;
use App\Models\User;
use App\Models\Vacancy;

class RequestVacancyMeeting
{
    /**
     * Request that an admin arrange a meeting with the vacancy's shortlisted candidates.
     *
     * @return bool Whether a new request was created or an old one reopened.
     */
    public function handle(Vacancy $vacancy, User $requester): bool
    {
        $meetingRequest = MeetingRequest::query()
            ->where('vacancy_id', $vacancy->id)
            ->first();

        if ($meetingRequest === null) {
            MeetingRequest::query()->create([
                'vacancy_id' => $vacancy->id,
                'company_id' => $vacancy->company_id,
                'requested_by' => $requester->id,
                'status' => MeetingRequestStatus::Pending,
            ]);

            return true;
        }

        if ($meetingRequest->isDeclined()) {
            $meetingRequest->update([
                'requested_by' => $requester->id,
                'status' => MeetingRequestStatus::Pending,
                'scheduled_at' => null,
            ]);

            return true;
        }

        return false;
    }
}
