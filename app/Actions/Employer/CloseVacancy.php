<?php

namespace App\Actions\Employer;

use App\Enums\VacancyStatus;
use App\Models\Vacancy;

class CloseVacancy
{
    public function handle(Vacancy $vacancy): Vacancy
    {
        $vacancy->update([
            'status' => VacancyStatus::Closed,
            'closed_at' => now(),
        ]);

        return $vacancy->refresh();
    }
}
