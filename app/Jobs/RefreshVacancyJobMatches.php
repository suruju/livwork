<?php

namespace App\Jobs;

use App\Models\JobMatch;
use App\Models\StudentProfile;
use App\Models\Vacancy;
use App\Services\Matching\Contracts\VacancyMatcher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;

class RefreshVacancyJobMatches implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(public int $vacancyId)
    {
        //
    }

    public function uniqueId(): string
    {
        return (string) $this->vacancyId;
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    /**
     * @return array<int, RateLimited>
     */
    public function middleware(): array
    {
        return [(new RateLimited('job-matches'))->releaseAfter(10)];
    }

    public function handle(VacancyMatcher $matcher): void
    {
        $vacancy = Vacancy::query()->find($this->vacancyId);

        if ($vacancy === null || ! $vacancy->isOpen()) {
            JobMatch::query()
                ->where('vacancy_id', $this->vacancyId)
                ->delete();

            return;
        }

        $matchedProfileIds = [];

        StudentProfile::query()
            ->with(['skills', 'experiences'])
            ->chunkById(100, function ($profiles) use ($matcher, $vacancy, &$matchedProfileIds): void {
                foreach ($profiles as $profile) {
                    if (! $profile->hasMatchingSignals()) {
                        JobMatch::query()
                            ->where('student_profile_id', $profile->id)
                            ->where('vacancy_id', $vacancy->id)
                            ->delete();

                        continue;
                    }

                    $result = $matcher->score($profile, $vacancy);

                    JobMatch::query()->updateOrCreate(
                        [
                            'student_profile_id' => $profile->id,
                            'vacancy_id' => $vacancy->id,
                        ],
                        [
                            'score' => $result->score,
                            'breakdown' => $result->toBreakdown(),
                            'calculated_at' => now(),
                        ],
                    );

                    $matchedProfileIds[] = $profile->id;
                }
            });

        $staleMatches = JobMatch::query()->where('vacancy_id', $vacancy->id);

        if ($matchedProfileIds === []) {
            $staleMatches->delete();

            return;
        }

        $staleMatches->whereNotIn('student_profile_id', $matchedProfileIds)->delete();
    }
}
