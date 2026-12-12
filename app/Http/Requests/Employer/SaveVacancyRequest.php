<?php

namespace App\Http\Requests\Employer;

use App\Enums\EmploymentType;
use App\Enums\ExperienceLevel;
use App\Enums\SalaryPeriod;
use App\Enums\StudyLevel;
use App\Enums\WorkplaceType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveVacancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEmployer() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'required_skills' => $this->normalizeList($this->input('required_skills')),
            'preferred_skills' => $this->normalizeList($this->input('preferred_skills')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:140'],
            'summary' => ['required', 'string', 'max:280'],
            'description' => ['required', 'string', 'max:8000'],
            'responsibilities' => ['nullable', 'string', 'max:8000'],
            'requirements' => ['nullable', 'string', 'max:8000'],
            'benefits' => ['nullable', 'string', 'max:8000'],
            'application_url' => ['nullable', 'url', 'max:255'],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'workplace_type' => ['required', Rule::enum(WorkplaceType::class)],
            'city' => ['required', 'string', 'max:80'],
            'country' => ['required', 'string', 'max:80'],
            'salary_min' => ['nullable', 'integer', 'min:0', 'max:1000000', 'required_with:salary_max'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'max:1000000', 'gte:salary_min'],
            'salary_currency' => ['required', Rule::in(array_keys(config('livwork.currencies')))],
            'salary_period' => ['required', Rule::enum(SalaryPeriod::class)],
            'hours_per_week' => ['nullable', 'integer', 'min:1', 'max:80'],
            'start_date' => ['nullable', 'date'],
            'application_deadline' => ['nullable', 'date'],
            'positions_available' => ['required', 'integer', 'min:1', 'max:100'],
            'required_skills' => ['nullable', 'array', 'max:12'],
            'required_skills.*' => ['string', 'max:60'],
            'preferred_skills' => ['nullable', 'array', 'max:12'],
            'preferred_skills.*' => ['string', 'max:60'],
            'min_study_level' => ['nullable', Rule::enum(StudyLevel::class)],
            'experience_level' => ['nullable', Rule::enum(ExperienceLevel::class)],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function normalizeList(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return collect($items)
            ->filter(fn (mixed $item): bool => is_string($item))
            ->map(fn (string $item): string => trim($item))
            ->filter()
            ->unique(fn (string $item): string => mb_strtolower($item))
            ->take(12)
            ->values()
            ->all();
    }
}
