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

class RefreshStudentJobMatches implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(public int $studentProfileId)
    {
        //
    }

    public function uniqueId(): string
    {
        return (string) $this->studentProfileId;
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
        $profile = StudentProfile::query()
            ->with(['skills', 'experiences'])
            ->find($this->studentProfileId);

        if ($profile === null || ! $profile->hasMatchingSignals()) {
            JobMatch::query()
                ->where('student_profile_id', $this->studentProfileId)
                ->delete();

            return;
        }

        $openVacancyIds = [];

        Vacancy::query()
            ->open()
            ->with('company')
            ->chunkById(100, function ($vacancies) use ($matcher, $profile, &$openVacancyIds): void {
                foreach ($vacancies as $vacancy) {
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

                    $openVacancyIds[] = $vacancy->id;
                }
            });

        $staleMatches = JobMatch::query()->where('student_profile_id', $profile->id);

        if ($openVacancyIds === []) {
            $staleMatches->delete();

            return;
        }

        $staleMatches->whereNotIn('vacancy_id', $openVacancyIds)->delete();
    }
}
