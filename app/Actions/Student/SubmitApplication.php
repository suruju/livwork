<?php

namespace App\Actions\Student;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\StudentProfile;
use App\Models\Vacancy;

class SubmitApplication
{
    public function handle(StudentProfile $profile, Vacancy $vacancy, ?string $coverLetter): Application
    {
        return $profile->applications()->firstOrCreate(
            ['vacancy_id' => $vacancy->id],
            [
                'status' => ApplicationStatus::Submitted,
                'cover_letter' => $coverLetter,
                'status_updated_at' => now(),
            ],
        );
    }
}
