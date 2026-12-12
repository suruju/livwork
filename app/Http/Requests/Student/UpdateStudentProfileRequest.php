<?php

namespace App\Http\Requests\Student;

use App\Enums\StudyLevel;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:30'],
            'headline' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:80'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'arrival_date' => ['nullable', 'date'],
            'study_level' => ['nullable', Rule::enum(StudyLevel::class)],
            'institution' => ['nullable', 'string', 'max:120'],
            'field_of_study' => ['nullable', 'string', 'max:120'],
            'graduation_date' => ['nullable', 'date'],
            'budget_min' => ['nullable', 'integer', 'min:0', 'max:100000', 'required_with:budget_max'],
            'budget_max' => ['nullable', 'integer', 'min:0', 'max:100000', 'gte:budget_min'],
            'currency' => ['required', Rule::in(array_keys(config('livwork.currencies')))],
            'expected_salary_min' => ['nullable', 'integer', 'min:0', 'max:100000', 'required_with:expected_salary_max'],
            'expected_salary_max' => ['nullable', 'integer', 'min:0', 'max:100000', 'gte:expected_salary_min'],
            'expected_salary_currency' => ['nullable', Rule::in(array_keys(config('livwork.currencies'))), 'required_with:expected_salary_min,expected_salary_max'],
            'preferred_city' => ['nullable', 'string', 'max:80'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
        ];
    }
}
