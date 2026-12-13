<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\VacancyStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployerApplicationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employer_can_view_applicants_for_own_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);
        $this->unlockVacancy($application->vacancy);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applicants.index', $application->vacancy))
            ->assertOk()
            ->assertSee($application->studentProfile->user->name)
            ->assertDontSee($application->studentProfile->user->email)
            ->assertDontSee($application->studentProfile->phone)
            ->assertSee('Applicants');
    }

    public function test_unpaid_employer_sees_locked_applicant_count_without_details(): void
    {
        app(CandidateUnlockPricing::class)->updateApplicantFreePreviewLimit(0);

        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applicants.index', $application->vacancy))
            ->assertOk()
            ->assertSee('Applicant records are locked')
            ->assertSee('1 applicant is waiting for review.')
            ->assertDontSee($application->studentProfile->user->name)
            ->assertDontSee($application->studentProfile->user->email);
    }

    public function test_employer_cannot_view_applicants_for_another_employers_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor(User::factory()->employer()->create());

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applicants.index', $application->vacancy))
            ->assertNotFound();
    }

    public function test_employer_can_view_applicant_detail(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer, [
            'cover_letter' => 'I have two years of hospitality experience.',
        ]);
        $this->unlockVacancy($application->vacancy);

        $this->actingAs($employer)
            ->get(route('employer.applications.show', $application))
            ->assertOk()
            ->assertSee($application->studentProfile->user->name)
            ->assertDontSee($application->studentProfile->user->email)
            ->assertDontSee($application->studentProfile->phone)
            ->assertSee('I have two years of hospitality experience.')
            ->assertSee('Download generated PDF');
    }

    public function test_unpaid_employer_cannot_open_applicant_detail(): void
    {
        app(CandidateUnlockPricing::class)->updateApplicantFreePreviewLimit(0);

        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);

        $this->actingAs($employer)
            ->get(route('employer.applications.show', $application))
            ->assertForbidden();
    }

    public function test_employer_cannot_view_another_employers_applicant(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor(User::factory()->employer()->create());

        $this->actingAs($employer)
            ->get(route('employer.applications.show', $application))
            ->assertNotFound();
    }

    public function test_employer_can_shortlist_an_application(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);
        $this->unlockVacancy($application->vacancy);

        $this->actingAs($employer)
            ->patch(route('employer.applications.status', $application), [
                'status' => ApplicationStatus::Shortlisted->value,
            ])
            ->assertRedirect();

        $application->refresh();

        $this->assertSame(ApplicationStatus::Shortlisted, $application->status);
        $this->assertNotNull($application->status_updated_at);
    }

    public function test_employer_cannot_set_an_invalid_application_status(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);

        $response = $this->actingAs($employer)
            ->from(route('employer.applications.show', $application))
            ->patch(route('employer.applications.status', $application), [
                'status' => ApplicationStatus::Submitted->value,
            ]);

        $response->assertRedirect(route('employer.applications.show', $application));
        $response->assertSessionHasErrors('status');
        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);
    }

    public function test_employer_cannot_update_another_employers_application(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor(User::factory()->employer()->create());

        $this->actingAs($employer)
            ->patch(route('employer.applications.status', $application), [
                'status' => ApplicationStatus::Shortlisted->value,
            ])
            ->assertNotFound();

        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);
    }

    public function test_employer_cannot_change_a_withdrawn_application(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer, [
            'status' => ApplicationStatus::Withdrawn,
            'status_updated_at' => now(),
        ]);
        $this->unlockVacancy($application->vacancy);

        $this->actingAs($employer)
            ->patch(route('employer.applications.status', $application), [
                'status' => ApplicationStatus::Shortlisted->value,
            ])
            ->assertForbidden();

        $this->assertSame(ApplicationStatus::Withdrawn, $application->fresh()->status);
    }

    public function test_student_cannot_access_employer_application_review(): void
    {
        $student = User::factory()->student()->create();
        $application = $this->applicationFor(User::factory()->employer()->create());

        $this->actingAs($student)
            ->get(route('employer.applications.show', $application))
            ->assertForbidden();
    }

    public function test_employer_can_download_an_applicants_generated_resume(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);
        $this->unlockVacancy($application->vacancy);

        $this->actingAs($employer)
            ->get(route('employer.applications.resume', $application))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_unpaid_employer_cannot_download_applicant_resume(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);

        $this->actingAs($employer)
            ->get(route('employer.applications.resume', $application))
            ->assertForbidden();
    }

    public function test_employer_can_download_an_applicants_uploaded_resume(): void
    {
        Storage::fake('local');

        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);
        $this->unlockVacancy($application->vacancy);

        Storage::disk('local')->put('student-resumes/resume.pdf', 'resume contents');

        $application->studentProfile->update([
            'resume_path' => 'student-resumes/resume.pdf',
            'resume_original_name' => 'amina-patel-resume.pdf',
        ]);

        $this->actingAs($employer)
            ->get(route('employer.applications.resume.uploaded', $application))
            ->assertOk()
            ->assertDownload('amina-patel-resume.pdf');
    }

    public function test_employer_cannot_download_another_employers_applicant_resume(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor(User::factory()->employer()->create());

        $this->actingAs($employer)
            ->get(route('employer.applications.resume', $application))
            ->assertNotFound();
    }

    public function test_employer_can_unlock_applicant_records_when_only_applications_exist(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.unlock', $application->vacancy))
            ->assertRedirect(route('employer.vacancies.candidates.index', $application->vacancy));

        $this->assertDatabaseHas('vacancy_unlocks', [
            'vacancy_id' => $application->vacancy_id,
            'status' => 'paid',
        ]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applicants.index', $application->vacancy))
            ->assertOk()
            ->assertSee($application->studentProfile->user->name)
            ->assertDontSee('Applicant records are locked');
    }

    public function test_paid_employer_can_still_review_applicants_after_vacancy_closes(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->applicationFor($employer);
        $this->unlockVacancy($application->vacancy);

        $application->vacancy->update(['status' => VacancyStatus::Closed]);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.applicants.index', $application->vacancy))
            ->assertOk()
            ->assertSee($application->studentProfile->user->name);

        $this->actingAs($employer)
            ->get(route('employer.applications.show', $application))
            ->assertOk()
            ->assertSee($application->studentProfile->user->name);
    }

    /**
     * @param  array<string, mixed>  $applicationOverrides
     */
    private function applicationFor(User $employer, array $applicationOverrides = []): Application
    {
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->published()->create();
        $student = User::factory()->student()->create(['name' => 'Amina Patel']);
        $profile = StudentProfile::factory()->for($student)->create([
            'headline' => 'Hospitality student',
        ]);

        return Application::factory()
            ->for($vacancy)
            ->for($profile, 'studentProfile')
            ->create($applicationOverrides);
    }

    private function unlockVacancy(Vacancy $vacancy): VacancyUnlock
    {
        return VacancyUnlock::factory()
            ->for($vacancy)
            ->paid()
            ->create(['company_id' => $vacancy->company_id]);
    }
}
