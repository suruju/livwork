<?php

namespace Tests\Feature;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\VacancyUnlockStatus;
use App\Models\Application;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\JobMatch;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmployerCandidateTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_employer_sees_only_qualified_candidate_count_on_vacancy_index(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $this->createMatch($vacancy, 'High Match', 82);
        $this->createMatch($vacancy, 'Possible Match', 44);
        $this->createMatch($vacancy, 'Low Match', 39);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.index'))
            ->assertOk()
            ->assertSee('2 candidates')
            ->assertDontSee('3 candidates');
    }

    #[DataProvider('missingQualificationDetails')]
    public function test_employer_does_not_see_candidate_with_missing_qualification_details(string $missingField, string $candidateName): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, $candidateName, 90);
        $match->studentProfile->update([$missingField => null]);

        $this->assertSame(0, $vacancy->qualifiedJobMatches()->count());

        $this->actingAs($employer)
            ->get(route('employer.vacancies.index'))
            ->assertOk()
            ->assertSee('0 candidates');

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('No qualified candidates yet')
            ->assertDontSee($candidateName);
    }

    public function test_vacancy_index_shows_orange_shortlisted_button_before_candidates_without_duplicate_buttons(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $qualified = $this->createMatch($vacancy, 'Shortlisted Qualified', 82);
        $qualified->update(['shortlisted_at' => now()]);
        $applicantOnly = $this->createMatch($vacancy, 'Shortlisted Applicant', 12);
        $applicantOnly->update(['shortlisted_at' => now()]);

        Application::factory()
            ->for($vacancy)
            ->for($applicantOnly->studentProfile, 'studentProfile')
            ->create();

        $response = $this->actingAs($employer)
            ->get(route('employer.vacancies.index'))
            ->assertOk()
            ->assertSee('2 shortlisted')
            ->assertSeeInOrder(['2 shortlisted', '1 candidate']);

        // Left badges are the only candidate/applicant links now: the
        // shortlisted badge, the candidates badge, and the applicants badge.
        $content = $response->getContent();
        $this->assertSame(2, substr_count($content, route('employer.vacancies.candidates.index', $vacancy)));
        $this->assertSame(1, substr_count($content, route('employer.vacancies.candidates.index', [$vacancy, 'tab' => 'shortlisted'])));
        $this->assertSame(1, substr_count($content, route('employer.vacancies.applicants.index', $vacancy)));
    }

    public function test_shortlisted_tab_is_reachable_when_only_applicants_exist(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $applicantOnly = $this->createMatch($vacancy, 'Only Applicant Shortlisted', 12);
        $applicantOnly->update(['shortlisted_at' => now()]);

        Application::factory()
            ->for($vacancy)
            ->for($applicantOnly->studentProfile, 'studentProfile')
            ->create();

        $this->actingAs($employer)
            ->get(route('employer.vacancies.index'))
            ->assertOk()
            ->assertSee('1 shortlisted')
            ->assertSee('0 candidates');

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', [$vacancy, 'tab' => 'shortlisted']))
            ->assertOk()
            ->assertSee('Only Applicant Shortlisted')
            ->assertDontSee('No qualified candidates yet');
    }

    public function test_dashboard_qualified_candidate_count_links_to_candidate_list(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $this->createMatch($vacancy, 'Dashboard Candidate', 80);

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertOk()
            ->assertSee(route('employer.vacancies.candidates.index', $vacancy), false)
            ->assertSee('1 qualified candidate');
    }

    public function test_candidate_page_locks_one_average_qualified_preview_candidate(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $this->createMatch($vacancy, 'Top Candidate', 90);
        $averageMatch = $this->createMatch($vacancy, 'Average Candidate', 70);
        $this->createMatch($vacancy, 'Lower Candidate', 50);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Average Candidate')
            ->assertSee('Locked candidate')
            ->assertSee('Unlock candidates & applicants')
            ->assertDontSee('Top Candidate')
            ->assertDontSee('Lower Candidate');

        $vacancy->refresh();

        $this->assertSame($averageMatch->student_profile_id, $vacancy->preview_student_profile_id);
        $this->assertNotNull($vacancy->preview_locked_at);
    }

    public function test_locked_preview_stays_stable_when_a_higher_scoring_candidate_appears(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $lockedMatch = $this->createMatch($vacancy, 'Locked Candidate', 80);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Locked Candidate');

        $this->createMatch($vacancy, 'Newcomer Candidate', 95);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Locked Candidate')
            ->assertDontSee('Newcomer Candidate');

        $vacancy->refresh();

        $this->assertSame($lockedMatch->student_profile_id, $vacancy->preview_student_profile_id);
    }

    public function test_unpaid_employer_can_view_only_the_average_preview_profile(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $topMatch = $this->createMatch($vacancy, 'Top Hidden Candidate', 85);
        $previewMatch = $this->createMatch($vacancy, 'Average Preview Candidate', 65);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Average Preview Candidate')
            ->assertDontSee('Top Hidden Candidate');

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.show', [$vacancy, $previewMatch->studentProfile]))
            ->assertOk()
            ->assertSee('Average Preview Candidate')
            ->assertSee('Free preview');

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.show', [$vacancy, $topMatch->studentProfile]))
            ->assertNotFound();
    }

    public function test_mock_unlock_records_price_and_reveals_all_qualified_candidates(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $this->createMatch($vacancy, 'Amina Candidate', 88);
        $this->createMatch($vacancy, 'Ben Candidate', 66);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.unlock', $vacancy))
            ->assertRedirect(route('employer.vacancies.candidates.index', $vacancy));

        $unlock = VacancyUnlock::query()->firstOrFail();

        $this->assertSame(VacancyUnlockStatus::Paid, $unlock->status);
        $this->assertSame(2900, $unlock->amount);
        $this->assertSame('GBP', $unlock->currency);
        $this->assertNotNull($unlock->paid_at);
        $this->assertStringStartsWith('mock_', $unlock->payment_reference);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Amina Candidate')
            ->assertSee('Ben Candidate')
            ->assertSee('Unlocked');
    }

    public function test_unlock_is_idempotent_per_vacancy(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $this->createMatch($vacancy, 'Candidate One', 75);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.unlock', $vacancy));

        $firstUnlock = VacancyUnlock::query()->firstOrFail();

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.unlock', $vacancy));

        $this->assertDatabaseCount('vacancy_unlocks', 1);
        $this->assertSame($firstUnlock->id, VacancyUnlock::query()->firstOrFail()->id);
    }

    public function test_candidate_page_shows_the_free_preview_count_configured_by_the_admin(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        app(CandidateUnlockPricing::class)->update(2900, 'GBP', 2);

        $this->createMatch($vacancy, 'Free One Candidate', 90);
        $this->createMatch($vacancy, 'Free Two Candidate', 70);
        $this->createMatch($vacancy, 'Hidden Three Candidate', 50);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Free One Candidate')
            ->assertSee('Free Two Candidate')
            ->assertDontSee('Hidden Three Candidate');

        $vacancy->refresh();

        $this->assertCount(2, $vacancy->preview_student_profile_ids);
    }

    public function test_free_preview_limit_of_zero_locks_every_qualified_candidate(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        app(CandidateUnlockPricing::class)->update(2900, 'GBP', 0);

        $this->createMatch($vacancy, 'Locked Only Candidate', 80);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('All qualified profiles stay locked until you unlock this vacancy.')
            ->assertDontSee('Locked Only Candidate');

        $vacancy->refresh();

        $this->assertSame([], $vacancy->preview_student_profile_ids);
        $this->assertNull($vacancy->preview_student_profile_id);
    }

    public function test_raising_the_free_preview_limit_keeps_the_existing_preview(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        app(CandidateUnlockPricing::class)->update(2900, 'GBP', 1);

        $original = $this->createMatch($vacancy, 'Original Middle Candidate', 70);
        $this->createMatch($vacancy, 'Top Hidden Candidate', 90);
        $this->createMatch($vacancy, 'Low Hidden Candidate', 50);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Original Middle Candidate');

        $this->createMatch($vacancy, 'Newcomer Candidate', 95);

        app(CandidateUnlockPricing::class)->update(2900, 'GBP', 2);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Original Middle Candidate')
            ->assertSee('Top Hidden Candidate')
            ->assertDontSee('Newcomer Candidate');

        $vacancy->refresh();

        $this->assertCount(2, $vacancy->preview_student_profile_ids);
        $this->assertContains($original->student_profile_id, $vacancy->preview_student_profile_ids);
    }

    public function test_unlocking_one_vacancy_does_not_unlock_another_vacancy(): void
    {
        [$employer, $company, $vacancy] = $this->employerWithVacancy();
        $otherVacancy = Vacancy::factory()->for($company)->published()->create();

        $this->createMatch($vacancy, 'First Vacancy Candidate', 80);
        $this->createMatch($otherVacancy, 'Other Vacancy Candidate', 80);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.unlock', $vacancy));

        $this->assertDatabaseHas('vacancy_unlocks', ['vacancy_id' => $vacancy->id]);
        $this->assertDatabaseMissing('vacancy_unlocks', ['vacancy_id' => $otherVacancy->id]);
        $this->assertFalse($otherVacancy->fresh()->hasPaidCandidateAccess());
    }

    public function test_closed_vacancy_cannot_be_unlocked_or_have_profiles_viewed(): void
    {
        [$employer, $company] = $this->employerWithVacancy();
        $vacancy = Vacancy::factory()->for($company)->closed()->create();
        $match = $this->createMatch($vacancy, 'Closed Candidate', 80);

        $this->actingAs($employer)
            ->from(route('employer.vacancies.candidates.index', $vacancy))
            ->post(route('employer.vacancies.candidates.unlock', $vacancy))
            ->assertRedirect(route('employer.vacancies.candidates.index', $vacancy))
            ->assertSessionHasErrors('candidates');

        $this->assertDatabaseCount('vacancy_unlocks', 0);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Candidate access is closed')
            ->assertDontSee('Closed Candidate');

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.show', [$vacancy, $match->studentProfile]))
            ->assertForbidden();
    }

    public function test_vacancy_with_no_qualified_candidates_cannot_be_unlocked(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $this->actingAs($employer)
            ->from(route('employer.vacancies.candidates.index', $vacancy))
            ->post(route('employer.vacancies.candidates.unlock', $vacancy))
            ->assertRedirect(route('employer.vacancies.candidates.index', $vacancy))
            ->assertSessionHasErrors('candidates');

        $this->assertDatabaseCount('vacancy_unlocks', 0);
    }

    public function test_employer_cannot_view_another_employers_candidates(): void
    {
        [$employer] = $this->employerWithVacancy();

        [, , $otherVacancy] = $this->employerWithVacancy();
        $this->createMatch($otherVacancy, 'Private Candidate', 90);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $otherVacancy))
            ->assertNotFound();
    }

    public function test_preview_reselects_when_locked_candidate_is_no_longer_qualified(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $lockedMatch = $this->createMatch($vacancy, 'Falling Candidate', 80);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Falling Candidate');

        $replacementMatch = $this->createMatch($vacancy, 'Replacement Candidate', 65);

        $lockedMatch->update(['score' => 30]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Replacement Candidate')
            ->assertDontSee('Falling Candidate');

        $vacancy->refresh();

        $this->assertSame($replacementMatch->student_profile_id, $vacancy->preview_student_profile_id);
    }

    public function test_employer_can_shortlist_a_preview_candidate(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Shortlist Me', 80);

        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $showUrl = route('employer.vacancies.candidates.show', [$vacancy, $match->studentProfile]);

        $this->actingAs($employer)
            ->from($showUrl)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
            ->assertRedirect($showUrl)
            ->assertSessionHas('status', 'Candidate shortlisted.');

        $this->assertNotNull($match->fresh()->shortlisted_at);
    }

    public function test_shortlisted_candidate_is_marked_in_the_candidate_list(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Marked Candidate', 80);
        $match->update(['shortlisted_at' => now()]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Marked Candidate')
            ->assertSee('Shortlisted');
    }

    public function test_employer_can_remove_a_candidate_from_the_shortlist(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Toggle Off Candidate', 80);
        $match->update(['shortlisted_at' => now()]);

        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $showUrl = route('employer.vacancies.candidates.show', [$vacancy, $match->studentProfile]);

        $this->actingAs($employer)
            ->from($showUrl)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
            ->assertRedirect($showUrl)
            ->assertSessionHas('status', 'Candidate removed from the shortlist.');

        $this->assertNull($match->fresh()->shortlisted_at);
    }

    public function test_employer_cannot_remove_a_paid_candidate_from_the_shortlist(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Paid Candidate', 80);
        $match->update(['shortlisted_at' => now()]);

        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id]);

        AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($vacancy->company)
            ->for($match->studentProfile, 'studentProfile')
            ->for($match->studentProfile->user, 'user')
            ->paid()
            ->create();

        $showUrl = route('employer.vacancies.candidates.show', [$vacancy, $match->studentProfile]);

        // The Shortlist card no longer offers removal once the deposit is paid.
        $this->actingAs($employer)
            ->get($showUrl)
            ->assertOk()
            ->assertDontSee('Remove from shortlist')
            ->assertSee('cannot be removed from the shortlist');

        // And the toggle endpoint itself refuses server-side.
        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
            ->assertForbidden();

        $this->assertNotNull($match->fresh()->shortlisted_at);
    }

    public function test_employer_cannot_shortlist_a_locked_candidate(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $previewMatch = $this->createMatch($vacancy, 'Preview Candidate', 90);
        $lockedMatch = $this->createMatch($vacancy, 'Locked Candidate', 50);

        $vacancy->update([
            'preview_student_profile_id' => $previewMatch->student_profile_id,
            'preview_student_profile_ids' => [$previewMatch->student_profile_id],
        ]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $lockedMatch->studentProfile]))
            ->assertNotFound();

        $this->assertNull($lockedMatch->fresh()->shortlisted_at);
    }

    public function test_employer_cannot_shortlist_a_non_qualified_candidate(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $lowMatch = $this->createMatch($vacancy, 'Low Scoring Candidate', 30);

        $vacancy->update([
            'preview_student_profile_id' => $lowMatch->student_profile_id,
            'preview_student_profile_ids' => [$lowMatch->student_profile_id],
        ]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $lowMatch->studentProfile]))
            ->assertNotFound();

        $this->assertNull($lowMatch->fresh()->shortlisted_at);
    }

    public function test_shortlist_fails_when_the_vacancy_is_closed(): void
    {
        [$employer, $company] = $this->employerWithVacancy();
        $vacancy = Vacancy::factory()->for($company)->closed()->create();
        $match = $this->createMatch($vacancy, 'Closed Shortlist Candidate', 80);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
            ->assertForbidden();

        $this->assertNull($match->fresh()->shortlisted_at);
    }

    public function test_another_employer_cannot_shortlist_a_candidate(): void
    {
        [$employer] = $this->employerWithVacancy();

        [, , $otherVacancy] = $this->employerWithVacancy();
        $match = $this->createMatch($otherVacancy, 'Private Shortlist Candidate', 80);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$otherVacancy, $match->studentProfile]))
            ->assertNotFound();
    }

    public function test_candidate_profile_hides_contact_details_for_free_preview_and_paid_access(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Private Contact Candidate', 80);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk();

        $showUrl = route('employer.vacancies.candidates.show', [$vacancy, $match->studentProfile]);

        $this->actingAs($employer)
            ->get($showUrl)
            ->assertOk()
            ->assertDontSee($match->studentProfile->user->email)
            ->assertDontSee($match->studentProfile->phone);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.unlock', $vacancy));

        $this->actingAs($employer)
            ->get($showUrl)
            ->assertOk()
            ->assertSee('Unlocked')
            ->assertDontSee($match->studentProfile->user->email)
            ->assertDontSee($match->studentProfile->phone);
    }

    public function test_candidates_page_shows_the_schedule_meeting_card_for_shortlisted_candidates(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Meeting Candidate', 80);
        $match->update(['shortlisted_at' => now()]);

        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Schedule a meeting')
            ->assertSee('Schedule a Meeting')
            ->assertSee('Send request to admin to schedule a meeting with the shortlisted candidates.')
            ->assertSee('Shortlisted candidates');
    }

    public function test_shortlisted_tab_lists_only_shortlisted_candidates(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $shortlisted = $this->createMatch($vacancy, 'Shortlisted Person', 80);
        $shortlisted->update(['shortlisted_at' => now()]);
        $this->createMatch($vacancy, 'Unlisted Person', 75);

        $vacancy->update([
            'preview_student_profile_id' => $shortlisted->student_profile_id,
            'preview_student_profile_ids' => [$shortlisted->student_profile_id],
        ]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'shortlisted']))
            ->assertOk()
            ->assertSee('Shortlisted Person')
            ->assertDontSee('Unlisted Person')
            ->assertSee('View profile');
    }

    public function test_scheduled_tab_lists_only_candidates_who_paid_the_deposit(): void
    {
        [$employer, $company, $vacancy] = $this->employerWithVacancy();

        $scheduled = $this->createMatch($vacancy, 'Scheduled Person', 85);
        $this->createMatch($vacancy, 'Unscheduled Person', 80);
        $scheduled->update(['shortlisted_at' => now()]);

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);

        AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($scheduled->studentProfile, 'studentProfile')
            ->for($scheduled->studentProfile->user, 'user')
            ->paid()
            ->create(['scheduled_for' => now()->addWeek()->setTime(10, 0)]);

        $vacancy->update([
            'preview_student_profile_id' => $scheduled->student_profile_id,
            'preview_student_profile_ids' => [$scheduled->student_profile_id],
        ]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
            ->assertOk()
            ->assertSee('Scheduled Person')
            ->assertSee('Scheduled')
            ->assertSee('Pending')
            ->assertSee('Hired')
            ->assertSee('Denied')
            ->assertDontSee('Unscheduled Person')
            ->assertDontSee('>Match<');
    }

    public function test_employer_can_update_a_scheduled_candidates_interview_status(): void
    {
        [$employer, $company, $vacancy] = $this->employerWithVacancy();
        $scheduled = $this->createMatch($vacancy, 'Interview Person', 85);
        $payment = $this->paidAppointmentFor($employer, $company, $vacancy, $scheduled);

        $this->actingAs($employer)
            ->from(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
            ->patch(route('employer.vacancies.candidates.scheduled-status', [$vacancy, $scheduled->studentProfile]), [
                'interview_status' => 'denied',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Record updated.');

        $this->assertSame('denied', $payment->fresh()->interview_status);

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.scheduled-status', [$vacancy, $scheduled->studentProfile]), [
                'interview_status' => 'hired',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Record updated.');

        $payment->refresh();
        $this->assertSame('hired', $payment->interview_status);
        $this->assertSame(AppointmentPaymentStatus::Forfeited, $payment->status);

        // Moving back from hired makes the payment refundable again.
        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.scheduled-status', [$vacancy, $scheduled->studentProfile]), [
                'interview_status' => 'denied',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Record updated.');

        $payment->refresh();
        $this->assertSame('denied', $payment->interview_status);
        $this->assertSame(AppointmentPaymentStatus::Paid, $payment->status);
    }

    public function test_scheduled_status_update_rejects_invalid_and_unpaid_candidates(): void
    {
        [$employer, $company, $vacancy] = $this->employerWithVacancy();
        $scheduled = $this->createMatch($vacancy, 'Paid Person', 85);
        $this->paidAppointmentFor($employer, $company, $vacancy, $scheduled);
        $unpaid = $this->createMatch($vacancy, 'Free Person', 80);

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.scheduled-status', [$vacancy, $scheduled->studentProfile]), [
                'interview_status' => 'maybe',
            ])
            ->assertSessionHasErrors('interview_status');

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.scheduled-status', [$vacancy, $unpaid->studentProfile]), [
                'interview_status' => 'hired',
            ])
            ->assertNotFound();

        [$otherEmployer] = $this->employerWithVacancy();

        $this->actingAs($otherEmployer)
            ->patch(route('employer.vacancies.candidates.scheduled-status', [$vacancy, $scheduled->studentProfile]), [
                'interview_status' => 'hired',
            ])
            ->assertNotFound();
    }

    private function paidAppointmentFor(User $employer, Company $company, Vacancy $vacancy, JobMatch $match): AppointmentPayment
    {
        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);

        return AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($match->studentProfile, 'studentProfile')
            ->for($match->studentProfile->user, 'user')
            ->paid()
            ->create(['scheduled_for' => now()->addWeek()->setTime(10, 0)]);
    }

    public function test_candidates_page_prompts_to_shortlist_before_requesting_a_meeting(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Plain Candidate', 80);

        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', $vacancy))
            ->assertOk()
            ->assertSee('Shortlist at least one candidate to request a meeting.');
    }

    public function test_employer_can_request_a_meeting_for_the_vacancy_shortlist(): void
    {
        [$employer, $company, $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Request Meeting Candidate', 80);
        $match->update(['shortlisted_at' => now()]);

        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $indexUrl = route('employer.vacancies.candidates.index', $vacancy);

        $this->actingAs($employer)
            ->from($indexUrl)
            ->post(route('employer.vacancies.candidates.meeting', $vacancy))
            ->assertRedirect($indexUrl)
            ->assertSessionHas('status', 'Meeting request sent to the admin.');

        $this->assertDatabaseHas('meeting_requests', [
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
            'requested_by' => $employer->id,
            'status' => 'pending',
        ]);
    }

    public function test_meeting_request_is_idempotent_for_the_same_vacancy(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Repeat Meeting Candidate', 80);
        $match->update(['shortlisted_at' => now()]);

        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $url = route('employer.vacancies.candidates.meeting', $vacancy);
        $indexUrl = route('employer.vacancies.candidates.index', $vacancy);

        $this->actingAs($employer)->from($indexUrl)->post($url);

        $this->actingAs($employer)
            ->from($indexUrl)
            ->post($url)
            ->assertRedirect($indexUrl)
            ->assertSessionHas('status', 'A meeting request for this vacancy is already with the admin.');

        $this->assertDatabaseCount('meeting_requests', 1);
    }

    public function test_employer_cannot_request_a_meeting_without_shortlisted_candidates(): void
    {
        [$employer, , $vacancy] = $this->employerWithVacancy();

        $match = $this->createMatch($vacancy, 'Not Shortlisted Candidate', 80);

        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.meeting', $vacancy))
            ->assertStatus(422);

        $this->assertDatabaseCount('meeting_requests', 0);
    }

    public function test_meeting_request_fails_when_the_vacancy_is_closed(): void
    {
        [$employer, $company] = $this->employerWithVacancy();
        $vacancy = Vacancy::factory()->for($company)->closed()->create();
        $match = $this->createMatch($vacancy, 'Closed Meeting Candidate', 80);
        $match->update(['shortlisted_at' => now()]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.meeting', $vacancy))
            ->assertForbidden();

        $this->assertDatabaseCount('meeting_requests', 0);
    }

    public function test_another_employer_cannot_request_a_meeting(): void
    {
        [$employer] = $this->employerWithVacancy();

        [, , $otherVacancy] = $this->employerWithVacancy();
        $match = $this->createMatch($otherVacancy, 'Foreign Meeting Candidate', 80);
        $match->update(['shortlisted_at' => now()]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.meeting', $otherVacancy))
            ->assertNotFound();

        $this->assertDatabaseCount('meeting_requests', 0);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function missingQualificationDetails(): array
    {
        return [
            'arrival date' => ['arrival_date', 'No Arrival Date Candidate'],
            'preferred city' => ['preferred_city', 'No Preferred City Candidate'],
            'country' => ['country', 'No Country Candidate'],
        ];
    }

    /**
     * @return array{User, Company, Vacancy}
     */
    private function employerWithVacancy(): array
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->published()->create();

        return [$employer, $company, $vacancy];
    }

    private function createMatch(Vacancy $vacancy, string $studentName, int $score): JobMatch
    {
        $student = User::factory()->student()->create(['name' => $studentName]);
        $profile = StudentProfile::factory()->for($student)->create();

        return JobMatch::factory()
            ->for($vacancy)
            ->for($profile, 'studentProfile')
            ->create(['score' => $score]);
    }
}
