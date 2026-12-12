<?php

namespace Tests\Feature;

use App\Enums\ExperienceLevel;
use App\Enums\SalaryPeriod;
use App\Enums\StudyLevel;
use App\Enums\WorkplaceType;
use App\Jobs\RefreshStudentJobMatches;
use App\Jobs\RefreshVacancyJobMatches;
use App\Models\JobMatch;
use App\Models\StudentProfile;
use App\Models\StudentSkill;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\Matching\Contracts\VacancyMatcher;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class JobMatchingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_rule_based_matcher_scores_a_strong_match(): void
    {
        Queue::fake();

        $profile = $this->profile();

        StudentSkill::factory()->for($profile, 'studentProfile')->create(['name' => 'Communication']);
        StudentSkill::factory()->for($profile, 'studentProfile')->create(['name' => 'Customer service']);

        $vacancy = $this->vacancy([
            'required_skills' => ['Communication', 'Customer service'],
            'preferred_skills' => [],
        ]);

        $result = app(VacancyMatcher::class)->score($profile, $vacancy);

        $this->assertSame(100, $result->score);
        $this->assertSame([], $result->toBreakdown()['missing_skills']);
    }

    public function test_partial_match_reports_missing_skills_and_component_scores(): void
    {
        Queue::fake();

        $profile = $this->profile([
            'study_level' => StudyLevel::Bachelor,
            'preferred_city' => 'London',
            'arrival_date' => now()->addDays(30)->toDateString(),
        ]);

        StudentSkill::factory()->for($profile, 'studentProfile')->create(['name' => 'Communication']);

        $vacancy = $this->vacancy([
            'required_skills' => ['Communication', 'Microsoft Excel'],
            'preferred_skills' => [],
            'city' => 'Manchester',
            'country' => 'United Kingdom',
            'workplace_type' => WorkplaceType::OnSite,
            'min_study_level' => StudyLevel::Bachelor,
            'experience_level' => ExperienceLevel::Mid,
            'start_date' => now()->toDateString(),
        ]);

        $result = app(VacancyMatcher::class)->score($profile, $vacancy);
        $components = collect($result->toBreakdown()['components'])->keyBy('key');

        $this->assertSame(61, $result->score);
        $this->assertSame(18, $components['required_skills']['score']);
        $this->assertSame(10, $components['preferred_skills']['score']);
        $this->assertSame(5, $components['title']['score']);
        $this->assertSame(5, $components['salary']['score']);
        $this->assertSame(15, $components['study_level']['score']);
        $this->assertSame(0, $components['experience']['score']);
        $this->assertSame(6, $components['location']['score']);
        $this->assertSame(2, $components['availability']['score']);
        $this->assertSame(['Microsoft Excel'], $result->toBreakdown()['missing_skills']);
    }

    public function test_title_and_salary_are_scored_as_matching_components(): void
    {
        Queue::fake();

        $profile = $this->profile();

        $matchingVacancy = $this->vacancy();
        $nonMatchingVacancy = $this->vacancy([
            'title' => 'Warehouse operative',
            'salary_min' => 9000,
            'salary_max' => 10000,
            'salary_currency' => 'USD',
        ]);

        $matchingComponents = collect(
            app(VacancyMatcher::class)->score($profile, $matchingVacancy)->toBreakdown()['components'],
        )->keyBy('key');

        $nonMatchingComponents = collect(
            app(VacancyMatcher::class)->score($profile, $nonMatchingVacancy)->toBreakdown()['components'],
        )->keyBy('key');

        $this->assertSame(5, $matchingComponents['title']['score']);
        $this->assertSame(5, $matchingComponents['salary']['score']);
        $this->assertSame(0, $nonMatchingComponents['title']['score']);
        $this->assertSame(0, $nonMatchingComponents['salary']['score']);
    }

    public function test_refresh_job_creates_a_match_for_an_open_vacancy(): void
    {
        $profile = $this->profile();
        $vacancy = $this->vacancy(['title' => 'Campus ambassador']);

        JobMatch::query()->delete();

        RefreshStudentJobMatches::dispatchSync($profile->id);

        $match = JobMatch::query()
            ->where('student_profile_id', $profile->id)
            ->where('vacancy_id', $vacancy->id)
            ->firstOrFail();

        $this->assertGreaterThan(0, $match->score);
        $this->assertNotNull($match->calculated_at);
        $this->assertArrayHasKey('components', $match->breakdown);
    }

    public function test_student_sees_only_recommended_open_vacancies(): void
    {
        Queue::fake();

        $profile = $this->profile();
        $student = $profile->user;

        $openHigh = $this->vacancy(['title' => 'High Match Role']);
        $openLow = $this->vacancy(['title' => 'Low Match Role']);
        $draftHigh = Vacancy::factory()->create(['title' => 'Draft High Role']);
        $expiredHigh = Vacancy::factory()->expired()->create(['title' => 'Expired High Role']);

        $this->match($profile, $openHigh, 88);
        $this->match($profile, $openLow, 20);
        $this->match($profile, $draftHigh, 90);
        $this->match($profile, $expiredHigh, 90);

        $this->actingAs($student)
            ->get(route('student.matches.index'))
            ->assertOk()
            ->assertSee('Recommended jobs')
            ->assertSee('High Match Role')
            ->assertSee('Strong match')
            ->assertDontSee('Low Match Role')
            ->assertDontSee('Draft High Role')
            ->assertDontSee('Expired High Role');
    }

    public function test_student_can_refresh_matches_from_the_recommendations_page(): void
    {
        $profile = $this->profile();
        $vacancy = $this->vacancy(['title' => 'Fresh Match']);
        $student = $profile->user;

        JobMatch::query()->delete();

        $this->actingAs($student)
            ->post(route('student.matches.refresh'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Matches refreshed.');

        $this->assertDatabaseHas('job_matches', [
            'student_profile_id' => $profile->id,
            'vacancy_id' => $vacancy->id,
        ]);
    }

    public function test_dashboard_and_job_board_show_match_details(): void
    {
        Queue::fake();

        $profile = $this->profile();
        $student = $profile->user;
        $vacancy = $this->vacancy(['title' => 'Front desk assistant']);

        $this->match($profile, $vacancy, 84);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Recommended for you')
            ->assertSee('Front desk assistant')
            ->assertSee('84%');

        $this->actingAs($student)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Front desk assistant')
            ->assertSee('84% match');

        $this->actingAs($student)
            ->get(route('jobs.show', $vacancy))
            ->assertOk()
            ->assertSee('Your match')
            ->assertSee('Required skills')
            ->assertSee('Skills to add')
            ->assertSee('Excel');
    }

    public function test_profile_and_vacancy_changes_dispatch_match_refresh_jobs(): void
    {
        Queue::fake();

        $profile = $this->profile();
        $vacancy = $this->vacancy();

        StudentSkill::factory()->for($profile, 'studentProfile')->create(['name' => 'Communication']);

        Queue::assertPushed(RefreshStudentJobMatches::class, fn (RefreshStudentJobMatches $job): bool => $job->studentProfileId === $profile->id);
        Queue::assertPushed(RefreshVacancyJobMatches::class, fn (RefreshVacancyJobMatches $job): bool => $job->vacancyId === $vacancy->id);
    }

    public function test_guests_and_employers_cannot_view_matches(): void
    {
        $this->get(route('student.matches.index'))
            ->assertRedirect(route('login'));

        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('student.matches.index'))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function profile(array $attributes = []): StudentProfile
    {
        return StudentProfile::factory()
            ->for(User::factory()->student())
            ->create(array_merge([
                'headline' => 'Campus assistant',
                'summary' => 'Friendly student with customer service experience.',
                'city' => 'Manchester',
                'country' => 'United Kingdom',
                'preferred_city' => 'Manchester',
                'arrival_date' => now()->addDays(30)->toDateString(),
                'study_level' => StudyLevel::Masters,
                'expected_salary_min' => 3000,
                'expected_salary_max' => 3500,
                'expected_salary_currency' => 'GBP',
            ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function vacancy(array $attributes = []): Vacancy
    {
        return Vacancy::factory()->published()->create(array_merge([
            'title' => 'Campus assistant',
            'city' => 'Manchester',
            'country' => 'United Kingdom',
            'workplace_type' => WorkplaceType::OnSite,
            'required_skills' => ['Communication'],
            'preferred_skills' => [],
            'min_study_level' => StudyLevel::Bachelor,
            'experience_level' => ExperienceLevel::Entry,
            'start_date' => now()->addDays(45)->toDateString(),
            'salary_min' => 3000,
            'salary_max' => 4000,
            'salary_currency' => 'GBP',
            'salary_period' => SalaryPeriod::Month,
            'hours_per_week' => 40,
        ], $attributes));
    }

    private function match(StudentProfile $profile, Vacancy $vacancy, int $score): JobMatch
    {
        return JobMatch::factory()
            ->for($profile, 'studentProfile')
            ->for($vacancy)
            ->create([
                'score' => $score,
                'breakdown' => [
                    'components' => [
                        [
                            'key' => 'required_skills',
                            'label' => __('Required skills'),
                            'score' => 20,
                            'max' => 40,
                            'detail' => __('Half of the required skills match your profile.'),
                        ],
                    ],
                    'matched_skills' => ['Communication'],
                    'missing_skills' => ['Excel'],
                ],
            ]);
    }
}
