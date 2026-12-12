<?php

namespace App\Actions\Student;

use App\Models\StudentProfile;

class CalculateProfileCompleteness
{
    /**
     * @return array{score: int, missing: list<string>, completed: bool}
     */
    public function handle(?StudentProfile $profile): array
    {
        $hasEducation = $profile
            ? ($profile->relationLoaded('educations')
                ? $profile->educations->isNotEmpty()
                : $profile->educations()->exists())
            : false;

        $hasExperience = $profile
            ? ($profile->relationLoaded('experiences')
                ? $profile->experiences->isNotEmpty()
                : $profile->experiences()->exists())
            : false;

        $skillCount = $profile
            ? ($profile->relationLoaded('skills')
                ? $profile->skills->count()
                : $profile->skills()->count())
            : 0;

        $checks = [
            ['weight' => 10, 'complete' => filled($profile?->headline), 'missing' => __('Add a professional headline')],
            ['weight' => 10, 'complete' => filled($profile?->summary), 'missing' => __('Write a short professional summary')],
            ['weight' => 10, 'complete' => filled($profile?->phone) && (filled($profile?->city) || filled($profile?->country)), 'missing' => __('Add your phone and current location')],
            ['weight' => 10, 'complete' => filled($profile?->arrival_date) && filled($profile?->preferred_city), 'missing' => __('Add your arrival date and preferred city')],
            ['weight' => 15, 'complete' => filled($profile?->study_level) && filled($profile?->institution) && filled($profile?->field_of_study), 'missing' => __('Complete your study details')],
            ['weight' => 10, 'complete' => $hasEducation, 'missing' => __('Add at least one education entry')],
            ['weight' => 10, 'complete' => $hasExperience, 'missing' => __('Add at least one work experience')],
            ['weight' => 15, 'complete' => $skillCount >= 3, 'missing' => __('Add at least three skills')],
            ['weight' => 5, 'complete' => filled($profile?->avatar_path), 'missing' => __('Upload a profile photo')],
            ['weight' => 5, 'complete' => filled($profile?->resume_path), 'missing' => __('Upload an existing resume')],
        ];

        $score = collect($checks)
            ->filter(fn (array $check): bool => $check['complete'])
            ->sum('weight');

        $missing = collect($checks)
            ->reject(fn (array $check): bool => $check['complete'])
            ->pluck('missing')
            ->values()
            ->all();

        return [
            'score' => min(100, $score),
            'missing' => $missing,
            'completed' => $score >= 100,
        ];
    }
}
