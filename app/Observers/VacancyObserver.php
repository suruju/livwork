<?php

namespace App\Observers;

use App\Jobs\RefreshVacancyJobMatches;
use App\Models\Vacancy;

class VacancyObserver
{
    public function saved(Vacancy $vacancy): void
    {
        RefreshVacancyJobMatches::dispatch($vacancy->id);
    }
}
