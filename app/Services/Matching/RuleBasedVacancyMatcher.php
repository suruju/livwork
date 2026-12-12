<?php

namespace App\Services\Matching;

use App\Enums\ExperienceLevel;
use App\Enums\SalaryPeriod;
use App\Enums\StudyLevel;
use App\Enums\WorkplaceType;
use App\Models\StudentExperience;
use App\Models\StudentProfile;
use App\Models\Vacancy;
use App\Services\Matching\Contracts\VacancyMatcher;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class RuleBasedVacancyMatcher implements VacancyMatcher
{
    public function score(StudentProfile $profile, Vacancy $vacancy): MatchResult
    {
        $profile->loadMissing(['skills', 'experiences']);

        $studentSkills = $profile->skills
            ->pluck('name')
            ->map(fn (string $name): string => $this->normalize($name))
            ->filter()
            ->unique()
            ->values();

        $requiredSkills = $this->skills($vacancy->required_skills);
        $preferredSkills = $this->skills($vacancy->preferred_skills);

        [$requiredScore, $matchedRequired, $missingRequired, $requiredDetail] = $this->matchSkills(
            $studentSkills,
            $requiredSkills,
            35,
            __('No required skills are listed.'),
            __(':matched of :total required skills match your profile.'),
        );

        [$preferredScore, $matchedPreferred, $missingPreferred, $preferredDetail] = $this->matchSkills(
            $studentSkills,
            $preferredSkills,
            10,
            __('No preferred skills are listed.'),
            __(':matched of :total preferred skills match your profile.'),
        );

        [$studyScore, $studyDetail] = $this->scoreStudyLevel($profile, $vacancy);
        [$experienceScore, $experienceDetail] = $this->scoreExperience($profile, $vacancy);
        [$locationScore, $locationDetail] = $this->scoreLocation($profile, $vacancy);
        [$availabilityScore, $availabilityDetail] = $this->scoreAvailability($profile, $vacancy);
        [$titleScore, $titleDetail] = $this->scoreTitle($profile, $vacancy);
        [$salaryScore, $salaryDetail] = $this->scoreSalary($profile, $vacancy);

        return new MatchResult(
            components: [
                [
                    'key' => 'required_skills',
                    'label' => __('Required skills'),
                    'score' => $requiredScore,
                    'max' => 35,
                    'detail' => $requiredDetail,
                ],
                [
                    'key' => 'preferred_skills',
                    'label' => __('Preferred skills'),
                    'score' => $preferredScore,
                    'max' => 10,
                    'detail' => $preferredDetail,
                ],
                [
                    'key' => 'title',
                    'label' => __('Job title'),
                    'score' => $titleScore,
                    'max' => 5,
                    'detail' => $titleDetail,
                ],
                [
                    'key' => 'salary',
                    'label' => __('Salary'),
                    'score' => $salaryScore,
                    'max' => 5,
                    'detail' => $salaryDetail,
                ],
                [
                    'key' => 'study_level',
                    'label' => __('Study level'),
                    'score' => $studyScore,
                    'max' => 15,
                    'detail' => $studyDetail,
                ],
                [
                    'key' => 'experience',
                    'label' => __('Experience'),
                    'score' => $experienceScore,
                    'max' => 15,
                    'detail' => $experienceDetail,
                ],
                [
                    'key' => 'location',
                    'label' => __('Location'),
                    'score' => $locationScore,
                    'max' => 10,
                    'detail' => $locationDetail,
                ],
                [
                    'key' => 'availability',
                    'label' => __('Availability'),
                    'score' => $availabilityScore,
                    'max' => 5,
                    'detail' => $availabilityDetail,
                ],
            ],
            matchedSkills: array_values(array_unique([...$matchedRequired, ...$matchedPreferred])),
            missingSkills: array_values(array_unique([...$missingRequired, ...$missingPreferred])),
        );
    }

    /**
     * @param  Collection<int, string>  $studentSkills
     * @param  array<int, string>  $vacancySkills
     * @return array{0: int, 1: array<int, string>, 2: array<int, string>, 3: string}
     */
    private function matchSkills(
        Collection $studentSkills,
        array $vacancySkills,
        int $maximum,
        string $emptyDetail,
        string $detailTemplate,
    ): array {
        if ($vacancySkills === []) {
            return [$maximum, [], [], $emptyDetail];
        }

        $matched = [];
        $missing = [];

        foreach ($vacancySkills as $skill) {
            if ($this->hasSkill($studentSkills, $skill)) {
                $matched[] = $skill;
            } else {
                $missing[] = $skill;
            }
        }

        $score = (int) round($maximum * count($matched) / count($vacancySkills));

        return [
            $score,
            $matched,
            $missing,
            __($detailTemplate, ['matched' => count($matched), 'total' => count($vacancySkills)]),
        ];
    }

    /**
     * @param  Collection<int, string>  $studentSkills
     */
    private function hasSkill(Collection $studentSkills, string $skill): bool
    {
        $normalized = $this->normalize($skill);

        if ($normalized === '') {
            return false;
        }

        return $studentSkills->contains(function (string $candidate) use ($normalized): bool {
            if ($candidate === $normalized) {
                return true;
            }

            if (mb_strlen($candidate) < 3 || mb_strlen($normalized) < 3) {
                return false;
            }

            return str_contains($candidate, $normalized) || str_contains($normalized, $candidate);
        });
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function scoreStudyLevel(StudentProfile $profile, Vacancy $vacancy): array
    {
        if ($vacancy->min_study_level === null || $vacancy->min_study_level === StudyLevel::Other) {
            return [15, __('No specific study level is required.')];
        }

        if ($profile->study_level === null) {
            return [0, __('Add your study level to improve this match.')];
        }

        $ranks = [
            StudyLevel::Language->value => 1,
            StudyLevel::Foundation->value => 2,
            StudyLevel::Bachelor->value => 3,
            StudyLevel::Masters->value => 4,
            StudyLevel::Doctorate->value => 5,
            StudyLevel::Other->value => 0,
        ];

        $requiredRank = $ranks[$vacancy->min_study_level->value] ?? 0;
        $studentRank = $ranks[$profile->study_level->value] ?? 0;

        if ($studentRank >= $requiredRank) {
            return [15, __('Your study level meets the role requirement.')];
        }

        if ($studentRank === $requiredRank - 1) {
            return [8, __('Your study level is one step below the listed requirement.')];
        }

        return [0, __('Your study level is below the listed requirement.')];
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function scoreExperience(StudentProfile $profile, Vacancy $vacancy): array
    {
        if ($vacancy->experience_level === null) {
            return [15, __('No experience level is listed.')];
        }

        $months = $this->experienceMonths($profile);
        $requiredMonths = match ($vacancy->experience_level) {
            ExperienceLevel::Entry => 0,
            ExperienceLevel::Mid => 24,
            ExperienceLevel::Senior => 60,
        };

        if ($months >= $requiredMonths) {
            return [15, __('Your experience meets the :level requirement.', [
                'level' => mb_strtolower($vacancy->experience_level->label()),
            ])];
        }

        $score = $requiredMonths === 0
            ? 0
            : (int) round(15 * min(1, $months / $requiredMonths));

        return [$score, __('You have about :years years of experience; this role is :level.', [
            'years' => round($months / 12, 1),
            'level' => mb_strtolower($vacancy->experience_level->label()),
        ])];
    }

    private function experienceMonths(StudentProfile $profile): int
    {
        return (int) $profile->experiences->sum(function (StudentExperience $experience): int {
            $start = $experience->start_date;

            if ($start === null) {
                return 0;
            }

            $end = $experience->is_current ? now() : ($experience->end_date ?? now());

            if ($end->lt($start)) {
                return 0;
            }

            return (int) $start->diffInMonths($end);
        });
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function scoreLocation(StudentProfile $profile, Vacancy $vacancy): array
    {
        if ($vacancy->workplace_type === WorkplaceType::Remote) {
            return [10, __('This role can be done remotely.')];
        }

        $studentCity = $this->normalize($profile->preferred_city ?: $profile->city);

        if ($studentCity === '') {
            return [0, __('Add a preferred city to improve this match.')];
        }

        if ($studentCity === $this->normalize($vacancy->city)) {
            return [10, __('This role is in your preferred city.')];
        }

        if ($profile->country !== null && $this->normalize($profile->country) === $this->normalize($vacancy->country)) {
            return [6, __('This role is in the same country as your profile.')];
        }

        return [0, __('This role is outside your preferred location.')];
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function scoreAvailability(StudentProfile $profile, Vacancy $vacancy): array
    {
        if ($vacancy->start_date === null || $profile->arrival_date === null) {
            return [5, __('No start date or arrival date to compare.')];
        }

        $start = $vacancy->start_date->copy()->startOfDay();
        $arrival = $profile->arrival_date->copy()->startOfDay();

        if ($start->greaterThanOrEqualTo($arrival)) {
            return [5, __('The start date works with your arrival date.')];
        }

        if ($start->diffInDays($arrival) <= 30) {
            return [2, __('The role starts shortly before you arrive.')];
        }

        return [0, __('The role starts before your arrival date.')];
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function scoreTitle(StudentProfile $profile, Vacancy $vacancy): array
    {
        $vacancyTitle = $this->normalize($vacancy->title);

        if ($vacancyTitle === '') {
            return [5, __('No job title is listed.')];
        }

        $candidateTitles = collect([$profile->headline, ...$profile->experiences->pluck('title')->all()])
            ->filter(fn (mixed $title): bool => is_string($title) && trim($title) !== '')
            ->map(fn (string $title): string => $this->normalize($title))
            ->filter()
            ->unique()
            ->values();

        if ($candidateTitles->isEmpty()) {
            return [0, __('Add a headline or work experience to improve title matching.')];
        }

        $vacancyTokens = explode(' ', $vacancyTitle);
        $bestScore = 0;

        foreach ($candidateTitles as $candidateTitle) {
            if ($candidateTitle === $vacancyTitle) {
                $bestScore = 5;

                break;
            }

            if (str_contains($candidateTitle, $vacancyTitle) || str_contains($vacancyTitle, $candidateTitle)) {
                $bestScore = max($bestScore, 4);

                continue;
            }

            $candidateTokens = explode(' ', $candidateTitle);
            $overlap = count(array_intersect($vacancyTokens, $candidateTokens));
            $ratio = $overlap / max(1, count($vacancyTokens));

            $bestScore = max($bestScore, match (true) {
                $ratio >= 0.75 => 4,
                $ratio >= 0.5 => 3,
                $overlap > 0 => 1,
                default => 0,
            });
        }

        return [
            $bestScore,
            $bestScore > 0
                ? __('Your profile title is similar to the role title.')
                : __('Your profile title differs from the role title.'),
        ];
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function scoreSalary(StudentProfile $profile, Vacancy $vacancy): array
    {
        $vacancyMin = $this->monthlySalary($vacancy->salary_min, $vacancy->salary_period, $vacancy->hours_per_week);
        $vacancyMax = $this->monthlySalary($vacancy->salary_max, $vacancy->salary_period, $vacancy->hours_per_week);

        if ($vacancyMin === null && $vacancyMax === null) {
            return [5, __('No salary range is listed for this role.')];
        }

        $studentMin = $profile->expected_salary_min;
        $studentMax = $profile->expected_salary_max;

        if ($studentMin === null && $studentMax === null) {
            return [0, __('Add your expected salary to improve this match.')];
        }

        $studentCurrency = mb_strtoupper((string) ($profile->expected_salary_currency ?: $profile->currency));
        $vacancyCurrency = mb_strtoupper((string) $vacancy->salary_currency);

        if ($studentCurrency === '' || $studentCurrency !== $vacancyCurrency) {
            return [0, __('Your expected salary currency does not match this role.')];
        }

        $studentMin ??= $studentMax;
        $studentMax ??= $studentMin;
        $vacancyMin ??= $vacancyMax;
        $vacancyMax ??= $vacancyMin;

        if ($studentMin > $vacancyMax) {
            return [0, __('Your expected salary is above this role salary range.')];
        }

        if ($studentMax < $vacancyMin) {
            return [3, __('Your expected salary is below this role salary range.')];
        }

        return [5, __('Your expected salary overlaps this role salary range.')];
    }

    private function monthlySalary(?int $amount, ?SalaryPeriod $period, ?int $hoursPerWeek): ?int
    {
        if ($amount === null) {
            return null;
        }

        return match ($period) {
            SalaryPeriod::Year => (int) round($amount / 12),
            SalaryPeriod::Hour => (int) round($amount * ($hoursPerWeek ?: 40) * 52 / 12),
            default => $amount,
        };
    }

    /**
     * @param  array<int, mixed>|null  $skills
     * @return array<int, string>
     */
    private function skills(?array $skills): array
    {
        return collect($skills)
            ->filter(fn (mixed $skill): bool => is_string($skill) && trim($skill) !== '')
            ->values()
            ->all();
    }

    private function normalize(?string $value): string
    {
        return Str::of((string) $value)
            ->lower()
            ->replaceMatches('/[^\pL\pN]+/u', ' ')
            ->squish()
            ->toString();
    }
}
