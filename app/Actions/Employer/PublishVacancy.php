<?php

namespace App\Actions\Employer;

use App\Enums\VacancyStatus;
use App\Models\Vacancy;

class PublishVacancy
{
    public function handle(Vacancy $vacancy): Vacancy
    {
        $vacancy->update([
            'status' => VacancyStatus::Published,
            'published_at' => $vacancy->published_at ?? now(),
            'closed_at' => null,
        ]);

        return $vacancy->refresh();
    }
}
