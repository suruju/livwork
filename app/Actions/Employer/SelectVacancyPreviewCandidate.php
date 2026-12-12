<?php

namespace App\Actions\Employer;

use App\Models\JobMatch;
use App\Models\Vacancy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SelectVacancyPreviewCandidate
{
    /**
     * @return Collection<int, JobMatch>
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

            $qualifiedMatches = $lockedVacancy->qualifiedJobMatches()
                ->with([
                    'studentProfile.user',
                    'studentProfile.skills',
                    'studentProfile.experiences',
                    'studentProfile.educations',
                ])
                ->orderByDesc('score')
                ->orderBy('student_profile_id');

            $qualifiedIds = (clone $qualifiedMatches)->pluck('student_profile_id')->all();
            $limit = max(0, $freePreviewLimit);

            if ($limit === 0 || $qualifiedIds === []) {
                $lockedVacancy->updateQuietly([
                    'preview_student_profile_id' => null,
                    'preview_student_profile_ids' => [],
                    'preview_locked_at' => null,
                ]);

                return collect();
            }

            $selectedIds = array_slice(
                array_values(array_intersect($lockedVacancy->previewStudentProfileIds(), $qualifiedIds)),
                0,
                $limit,
            );

            if (count($selectedIds) < $limit) {
                $qualifiedCount = count($qualifiedIds);
                $center = intdiv($qualifiedCount, 2);
                $offsets = [0];

                for ($distance = 1; $distance < $qualifiedCount; $distance++) {
                    $offsets[] = -$distance;
                    $offsets[] = $distance;
                }

                foreach ($offsets as $offset) {
                    if (count($selectedIds) >= $limit) {
                        break;
                    }

                    $index = $center + $offset;

                    if ($index < 0 || $index >= $qualifiedCount) {
                        continue;
                    }

                    $candidateId = $qualifiedIds[$index];

                    if (in_array($candidateId, $selectedIds, true)) {
                        continue;
                    }

                    $selectedIds[] = $candidateId;
                }
            }

            $lockedVacancy->updateQuietly([
                'preview_student_profile_id' => $selectedIds[0] ?? null,
                'preview_student_profile_ids' => $selectedIds,
                'preview_locked_at' => $selectedIds === [] ? null : now(),
            ]);

            return (clone $qualifiedMatches)
                ->whereIn('student_profile_id', $selectedIds)
                ->get()
                ->sortBy(fn (JobMatch $match): int => (int) array_search($match->student_profile_id, $selectedIds, true))
                ->values();
        });
    }
}
