<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StudentApplicationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_can_apply_to_an_open_vacancy(): void
    {
        $student = User::factory()->student()->create();
        $vacancy = Vacancy::factory()->published()->create(['title' => 'Campus barista']);

        $response = $this->actingAs($student)
            ->post(route('student.applications.store', $vacancy), [
                'cover_letter' => 'I can start in September and have cafe experience.',
            ]);

        $application = Application::query()->firstOrFail();

        $response->assertRedirect(route('student.applications.show', $application));
        $response->assertSessionHas('status', 'Application submitted.');

        $this->assertSame($student->id, $application->studentProfile->user_id);
        $this->assertSame($vacancy->id, $application->vacancy_id);
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertSame('I can start in September and have cafe experience.', $application->cover_letter);
        $this->assertNotNull($application->status_updated_at);
    }

    public function test_student_cannot_apply_twice_to_the_same_vacancy(): void
    {
        $student = User::factory()->student()->create();
        $vacancy = Vacancy::factory()->published()->create();

        $this->actingAs($student)
            ->post(route('student.applications.store', $vacancy), [
                'cover_letter' => 'First application.',
            ]);

        $application = Application::query()->firstOrFail();

        $response = $this->actingAs($student)
            ->post(route('student.applications.store', $vacancy), [
                'cover_letter' => 'Second application.',
            ]);

        $response->assertRedirect(route('student.applications.show', $application));
        $response->assertSessionHas('status', 'You have already applied to this role.');
        $this->assertDatabaseCount('applications', 1);
        $this->assertSame('First application.', $application->fresh()->cover_letter);
    }

    public function test_student_cannot_apply_to_a_draft_vacancy(): void
    {
        $student = User::factory()->student()->create();
        $vacancy = Vacancy::factory()->create();

        $this->actingAs($student)
            ->post(route('student.applications.store', $vacancy))
            ->assertNotFound();

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_student_cannot_apply_to_an_expired_vacancy(): void
    {
        $student = User::factory()->student()->create();
        $vacancy = Vacancy::factory()->expired()->create();

        $this->actingAs($student)
            ->post(route('student.applications.store', $vacancy))
            ->assertNotFound();

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_guest_cannot_apply_to_a_vacancy(): void
    {
        $vacancy = Vacancy::factory()->published()->create();

        $this->post(route('student.applications.store', $vacancy))
            ->assertRedirect(route('login'));
    }

    public function test_employer_cannot_apply_to_a_vacancy(): void
    {
        $employer = User::factory()->employer()->create();
        $vacancy = Vacancy::factory()->published()->create();

        $this->actingAs($employer)
            ->post(route('student.applications.store', $vacancy))
            ->assertForbidden();
    }

    public function test_cover_letter_is_limited_to_4000_characters(): void
    {
        $student = User::factory()->student()->create();
        $vacancy = Vacancy::factory()->published()->create();

        $response = $this->actingAs($student)
            ->from(route('jobs.show', $vacancy))
            ->post(route('student.applications.store', $vacancy), [
                'cover_letter' => str_repeat('a', 4001),
            ]);

        $response->assertRedirect(route('jobs.show', $vacancy));
        $response->assertSessionHasErrors('cover_letter');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_student_can_view_own_applications(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $vacancy = Vacancy::factory()->published()->create(['title' => 'Campus barista']);
        Application::factory()
            ->for($vacancy)
            ->for($profile, 'studentProfile')
            ->create();

        $this->actingAs($student)
            ->get(route('student.applications.index'))
            ->assertOk()
            ->assertSee('Campus barista')
            ->assertSee($vacancy->company->name);
    }

    public function test_student_can_view_own_application_detail(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $vacancy = Vacancy::factory()->published()->create(['title' => 'Campus barista']);
        $application = Application::factory()
            ->for($vacancy)
            ->for($profile, 'studentProfile')
            ->create(['cover_letter' => 'I would love to join the team.']);

        $this->actingAs($student)
            ->get(route('student.applications.show', $application))
            ->assertOk()
            ->assertSee('Campus barista')
            ->assertSee('I would love to join the team.')
            ->assertSee('Withdraw application');
    }

    public function test_student_cannot_view_another_students_application(): void
    {
        $student = User::factory()->student()->create();
        $application = Application::factory()->create();

        $this->actingAs($student)
            ->get(route('student.applications.show', $application))
            ->assertNotFound();
    }

    public function test_student_can_withdraw_a_submitted_application(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $application = Application::factory()
            ->for($profile, 'studentProfile')
            ->create();

        $this->actingAs($student)
            ->patch(route('student.applications.withdraw', $application))
            ->assertRedirect();

        $application->refresh();

        $this->assertSame(ApplicationStatus::Withdrawn, $application->status);
        $this->assertNotNull($application->status_updated_at);
    }

    public function test_student_cannot_withdraw_a_rejected_application(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $application = Application::factory()
            ->for($profile, 'studentProfile')
            ->rejected()
            ->create();

        $this->actingAs($student)
            ->patch(route('student.applications.withdraw', $application))
            ->assertForbidden();

        $this->assertSame(ApplicationStatus::Rejected, $application->fresh()->status);
    }

    public function test_student_cannot_withdraw_another_students_application(): void
    {
        $student = User::factory()->student()->create();
        $application = Application::factory()->create();

        $this->actingAs($student)
            ->patch(route('student.applications.withdraw', $application))
            ->assertNotFound();

        $this->assertSame(ApplicationStatus::Submitted, $application->fresh()->status);
    }

    public function test_job_page_shows_the_apply_form_to_a_student(): void
    {
        $student = User::factory()->student()->create();
        $vacancy = Vacancy::factory()->published()->create();

        $this->actingAs($student)
            ->get(route('jobs.show', $vacancy))
            ->assertOk()
            ->assertSee('Apply now')
            ->assertSee('Cover letter');
    }

    public function test_job_page_shows_existing_application_status(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $application = Application::factory()
            ->for($profile, 'studentProfile')
            ->shortlisted()
            ->create();

        $this->actingAs($student)
            ->get(route('jobs.show', $application->vacancy))
            ->assertOk()
            ->assertSee('Application sent')
            ->assertSee('Shortlisted')
            ->assertSee('View application');
    }

    public function test_job_page_prompts_guests_to_log_in_before_applying(): void
    {
        $vacancy = Vacancy::factory()->published()->create();

        $this->get(route('jobs.show', $vacancy))
            ->assertOk()
            ->assertSee('Log in')
            ->assertSee('Create account');
    }
}
