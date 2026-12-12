<?php

namespace App\Observers;

use App\Jobs\RefreshStudentJobMatches;
use App\Models\JobMatch;
use App\Models\StudentProfile;

class StudentProfileObserver
{
    public function saved(StudentProfile $studentProfile): void
    {
        RefreshStudentJobMatches::dispatch($studentProfile->id);
    }

    public function deleted(StudentProfile $studentProfile): void
    {
        JobMatch::query()
            ->where('student_profile_id', $studentProfile->id)
            ->delete();
    }
}
