<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\JobMatch;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\MeetingAppointmentRequestedNotification;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ApplicantFreePreviewTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Prevent the profile-match observer jobs from creating their own matches.
        Queue::fake();
    }

    public function test_free_preview_applicants_are_shown_and_other_applicants_stay_locked(): void
    {
        app(CandidateUnlockPricing::class)->updateApplicantFreePreviewLimit(2);

        [$employer, $vacancy] = $this->employerVacancy();

        $this->applicant($vacancy, 'Alpha Topscore', 90);
        $bravo = $this->applicant($vacancy, 'Bravo Second', 70);
        $charlie = $this->applicant($vacancy, 'Charlie Middle', 50);
        $this->applicant($vacancy, 'Delta Lowmatch', 10);
        $this->applicant($vacancy, 'Echo Nomatch', null);

        // Ranked by score [90, 70, 50, 10, none]: median-outward picks Charlie, then Bravo.
        $this->actingAs($employer)
            ->get(route('employer.vacancies.applicants.index', $vacancy))
            ->assertOk()
            ->assertSee('Charlie Middle')
            ->assertSee('Bravo Second')
            ->assertSee('Free preview')
            ->assertSee('Unlock all applicant records')
            ->assertDontSee('Alpha Topscore')
            ->assertDontSee('Delta Lowmatch')
            ->assertDontSee('Echo Nomatch')
            ->assertDontSee($bravo->studentProfile->user->email)
            ->assertDontSee($bravo->studentProfile->phone)
            ->assertDontSee($charlie->studentProfile->user->email);
    }

    public function test_preview_applicant_detail_is_viewable_but_status_and_resume_require_unlock(): void
    {
        app(CandidateUnlockPricing::class)->updateApplicantFreePreviewLimit(1);

        [$employer, $vacancy] = $this->employerVacancy();

        $top = $this->applicant($vacancy, 'Top Scorer', 90);
        $middle = $this->applicant($vacancy, 'Middle Preview', 50);
        $this->applicant($vacancy, 'Low Scorer', 10);

        // Ranked [90, 50, 10] with limit 1: the median (50) is the preview.
        $this->actingAs($employer)
            ->get(route('employer.applications.show', $middle))
            ->assertOk()
            ->assertSee('Middle Preview')
            ->assertSee('shown as a free preview')
            ->assertSee('Short List Candidate')
            ->assertDontSee('Download generated PDF');

        $this->actingAs($employer)
            ->get(route('employer.applications.show', $top))
            ->assertForbidden();

        $this->actingAs($employer)
            ->patch(route('employer.applications.status', $middle), [
                'status' => ApplicationStatus::Reviewed->value,
            ])
            ->assertForbidden();

        $this->actingAs($employer)
            ->get(route('employer.applications.resume', $middle))
            ->assertForbidden();

        $this->assertSame(ApplicationStatus::Submitted, $middle->fresh()->status);

        $this->actingAs($employer)
            ->from(route('employer.applications.show', $middle))
            ->post(route('employer.applications.shortlist', $middle))
            ->assertRedirect(route('employer.applications.show', $middle))
            ->assertSessionHas('status', 'Candidate shortlisted.');

        $this->assertNotNull(
            JobMatch::query()
                ->where('vacancy_id', $vacancy->id)
                ->where('student_profile_id', $middle->student_profile_id)
                ->value('shortlisted_at')
        );
    }

    public function test_employer_cannot_remove_a_paid_applicant_from_the_shortlist(): void
    {
        app(CandidateUnlockPricing::class)->updateApplicantFreePreviewLimit(1);

        [$employer, $vacancy] = $this->employerVacancy();
        $applicant = $this->applicant($vacancy, 'Paid Applicant', 50);

        $this->actingAs($employer)
            ->post(route('employer.applications.shortlist', $applicant))
            ->assertRedirect()
            ->assertSessionHas('status', 'Candidate shortlisted.');

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id]);

        AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($vacancy->company)
            ->for($applicant->studentProfile, 'studentProfile')
            ->for($applicant->studentProfile->user, 'user')
            ->paid()
            ->create();

        $this->actingAs($employer)
            ->get(route('employer.applications.show', $applicant))
            ->assertOk()
            ->assertDontSee('Remove from shortlist')
            ->assertSee('cannot be removed from the shortlist');

        $this->actingAs($employer)
            ->post(route('employer.applications.shortlist', $applicant))
            ->assertForbidden();

        $this->assertNotNull(
            JobMatch::query()
                ->where('vacancy_id', $vacancy->id)
                ->where('student_profile_id', $applicant->student_profile_id)
                ->value('shortlisted_at')
        );
    }

    public function test_nonqualified_applicant_can_be_shortlisted_and_scheduled_like_a_candidate(): void
    {
        app(CandidateUnlockPricing::class)->updateApplicantFreePreviewLimit(3);

        [$employer, $vacancy] = $this->employerVacancy();
        $target = $this->applicant($vacancy, 'Low Score Applicant', 10);
        $this->applicant($vacancy, 'High Score Applicant', 80);

        $this->actingAs($employer)
            ->post(route('employer.applications.shortlist', $target))
            ->assertRedirect()
            ->assertSessionHas('status', 'Candidate shortlisted.');

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.meeting', $vacancy))
            ->assertRedirect();

        $meetingRequest = MeetingRequest::query()->firstOrFail();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $student = $target->studentProfile->user;

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $target->student_profile_id,
            ])
            ->assertRedirect();

        $notification = $student->notifications()
            ->where('type', MeetingAppointmentRequestedNotification::class)
            ->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'paypal',
                'scheduled_for' => now()->addWeek()->format('Y-m-d\TH:i'),
                'agreed' => '1',
            ])
            ->assertRedirect();

        $payment = AppointmentPayment::query()->latest('id')->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.appointments.payments.demo.approve', $payment))
            ->assertRedirect(route('student.appointments.index'));

        $this->assertTrue($payment->fresh()->isPaid());

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', [$vacancy, 'tab' => 'scheduled']))
            ->assertOk()
            ->assertSee('Low Score Applicant')
            ->assertSee('Deposit paid')
            ->assertSee(route('employer.applications.show', $target), false);

        $this->actingAs($employer)
            ->get(route('employer.applications.show', $target))
            ->assertOk()
            ->assertSee('Low Score Applicant');
    }

    public function test_admin_can_set_the_applicant_free_preview_limit_independently(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $pricing = app(CandidateUnlockPricing::class);

        $this->actingAs($admin)
            ->put(route('admin.settings.applicant-free-preview.update'), [
                'free_preview_limit' => 51,
            ])
            ->assertSessionHasErrors('free_preview_limit');

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.applicant-free-preview.update'), [
                'free_preview_limit' => 3,
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'Free applicant preview limit updated.');

        $this->assertSame(3, $pricing->applicantFreePreviewLimit());
        $this->assertSame(1, $pricing->freePreviewLimit());

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Free applicant previews');

        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->put(route('admin.settings.applicant-free-preview.update'), [
                'free_preview_limit' => 5,
            ])
            ->assertForbidden();

        $this->assertSame(3, $pricing->applicantFreePreviewLimit());
    }

    /**
     * @return array{User, Vacancy}
     */
    private function employerVacancy(): array
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create(['name' => 'Acme Labs']);
        $vacancy = Vacancy::factory()->for($company)->published()->create(['title' => 'Project Manager']);

        return [$employer, $vacancy];
    }

    private function applicant(Vacancy $vacancy, string $name, ?int $score): Application
    {
        $student = User::factory()->student()->create(['name' => $name]);
        $profile = StudentProfile::factory()->for($student)->create(['headline' => 'Student applicant']);

        $application = Application::factory()
            ->for($vacancy)
            ->for($profile, 'studentProfile')
            ->create([
                'status' => ApplicationStatus::Submitted,
                'cover_letter' => 'I would love to join your team.',
            ]);

        if ($score !== null) {
            $vacancy->jobMatches()->updateOrCreate(
                ['student_profile_id' => $profile->id],
                ['score' => $score, 'breakdown' => [], 'calculated_at' => now()],
            );
        }

        return $application;
    }
}
