<?php

namespace App\Services\Matching\Contracts;

use App\Models\StudentProfile;
use App\Models\Vacancy;
use App\Services\Matching\MatchResult;

interface VacancyMatcher
{
    public function score(StudentProfile $profile, Vacancy $vacancy): MatchResult;
}
