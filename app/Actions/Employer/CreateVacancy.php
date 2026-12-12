<?php

namespace App\Actions\Employer;

use App\Enums\VacancyStatus;
use App\Models\Company;
use App\Models\Vacancy;
use Illuminate\Support\Str;

class CreateVacancy
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Company $company, array $data): Vacancy
    {
        return $company->vacancies()->create([
            ...$data,
            'slug' => $this->uniqueSlug($data['title']),
            'status' => VacancyStatus::Draft,
        ]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 150, '');
        $base = $base !== '' ? $base : 'vacancy';
        $slug = $base;
        $suffix = 2;

        while (Vacancy::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
