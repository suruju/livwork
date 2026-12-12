<?php

namespace App\Actions\Employer;

use App\Models\Vacancy;

class UpdateVacancy
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Vacancy $vacancy, array $data): Vacancy
    {
        $vacancy->update($data);

        return $vacancy->refresh();
    }
}
