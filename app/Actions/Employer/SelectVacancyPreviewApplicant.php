<?php

namespace App\Actions\Employer;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Vacancy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SelectVacancyPreviewApplicant
{
    /**
     * Select (and persist) the free-preview applicants for a vacancy,
     * mirroring the qualified-candidate preview selection: existing
     * previews that still apply are preserved, and any remaining slots
     * are filled from the middle of the score-ranked applicant list
     * outward. Applicants without a match score rank last.
     *
     * @return Collection<int, Application>
     */
    public function handle(Vacancy $vacancy, int $freePreviewLimit): Collection
    {
        return DB::transaction(function () use ($vacancy, $freePreviewLimit): Collection {
            $lockedVacancy = Vacancy::query()
                ->whereKey($vacancy->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedVacancy->isOpen()) {
                return collect();
            }

            $scores = $lockedVacancy->jobMatches()
                ->pluck('score', 'student_profile_id');

            $ranked = $lockedVacancy->applications()
                ->where('status', '!=', ApplicationStatus::Withdrawn->value)
                ->with('studentProfile.user')
                ->get()
                ->map(fn (Application $application): array => [
                    'application' => $application,
                    'profile_id' => (int) $application->student_profile_id,
                    'score' => (int) ($scores[$application->student_profile_id] ?? 0),
                ])
                ->sortByDesc([
                    ['score', 'desc'],
                    ['application.created_at', 'desc'],
                    ['application.id', 'desc'],
                ])
                ->values();

            $applicantIds = $ranked->pluck('profile_id')->all();
            $limit = max(0, $freePreviewLimit);

            if ($limit === 0 || $applicantIds === []) {
                $lockedVacancy->updateQuietly([
                    'preview_applicant_profile_ids' => [],
                    'preview_applicant_locked_at' => null,
                ]);

                return collect();
            }

            $selectedIds = array_slice(
                array_values(array_intersect($lockedVacancy->previewApplicantProfileIds(), $applicantIds)),
                0,
                $limit,
            );

            if (count($selectedIds) < $limit) {
                $applicantCount = count($applicantIds);
                $center = intdiv($applicantCount, 2);
                $offsets = [0];

                for ($distance = 1; $distance < $applicantCount; $distance++) {
                    $offsets[] = -$distance;
                    $offsets[] = $distance;
                }

                foreach ($offsets as $offset) {
                    if (count($selectedIds) >= $limit) {
                        break;
                    }

                    $index = $center + $offset;

                    if ($index < 0 || $index >= $applicantCount) {
                        continue;
                    }

                    $profileId = $applicantIds[$index];

                    if (in_array($profileId, $selectedIds, true)) {
                        continue;
                    }

                    $selectedIds[] = $profileId;
                }
            }

            $lockedVacancy->updateQuietly([
                'preview_applicant_profile_ids' => $selectedIds,
                'preview_applicant_locked_at' => $selectedIds === [] ? null : now(),
            ]);

            return $ranked
                ->whereIn('profile_id', $selectedIds)
                ->sortBy(fn (array $row): int => (int) array_search($row['profile_id'], $selectedIds, true))
                ->map(fn (array $row): Application => $row['application'])
                ->values();
        });
    }
}
