<?php

namespace Tests\Feature;

use App\Enums\StudyLevel;
use App\Models\StudentEducation;
use App\Models\StudentExperience;
use App\Models\StudentProfile;
use App\Models\StudentSkill;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_from_student_profile(): void
    {
        $this->get(route('student.profile.edit'))->assertRedirect(route('login'));
    }

    public function test_employer_cannot_access_student_profile(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('student.profile.edit'))
            ->assertForbidden();
    }

    public function test_student_profile_page_creates_and_renders_profile(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee('Build a profile that gets you shortlisted.')
            ->assertSee('Expected salary')
            ->assertSee('Minimum monthly salary')
            ->assertSee('Housing budget');

        $this->assertDatabaseHas('student_profiles', ['user_id' => $student->id]);
    }

    public function test_profile_page_renders_saved_sections(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()
            ->for($student)
            ->complete()
            ->has(StudentExperience::factory(), 'experiences')
            ->has(StudentEducation::factory(), 'educations')
            ->has(StudentSkill::factory()->count(3), 'skills')
            ->create()
            ->load(['experiences', 'educations', 'skills']);

        $this->actingAs($student)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee($profile->headline)
            ->assertSee($profile->experiences->first()->title)
            ->assertSee($profile->educations->first()->institution)
            ->assertSee($profile->skills->first()->name)
            ->assertSee('Download generated PDF');
    }

    public function test_profile_page_escapes_user_supplied_content(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create([
            'headline' => '<script>alert(1)</script>',
            'summary' => '<script>alert(2)</script>',
        ]);

        $response = $this->actingAs($student)->get(route('student.profile.edit'));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $response->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_student_can_update_profile(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)->put(route('student.profile.update'), [
            'headline' => 'Final-year computer science student',
            'summary' => 'I build accessible web applications and want to work in a product team.',
            'phone' => '+44 7700 900123',
            'city' => 'Manchester',
            'country' => 'United Kingdom',
            'nationality' => 'Indian',
            'arrival_date' => '2027-09-01',
            'study_level' => StudyLevel::Masters->value,
            'institution' => 'University of Manchester',
            'field_of_study' => 'Computer Science',
            'graduation_date' => '2028-09-01',
            'budget_min' => 700,
            'budget_max' => 1100,
            'currency' => 'GBP',
            'expected_salary_min' => 3500,
            'expected_salary_max' => 4500,
            'expected_salary_currency' => 'AUD',
            'preferred_city' => 'Manchester',
            'linkedin_url' => 'https://linkedin.com/in/test-student',
            'portfolio_url' => 'https://example.com',
        ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHas('status', 'Profile saved.');

        $this->assertDatabaseHas('student_profiles', [
            'user_id' => $student->id,
            'headline' => 'Final-year computer science student',
            'study_level' => StudyLevel::Masters->value,
            'budget_min' => 700,
            'budget_max' => 1100,
            'currency' => 'GBP',
            'expected_salary_min' => 3500,
            'expected_salary_max' => 4500,
            'expected_salary_currency' => 'AUD',
        ]);

        $this->assertSame(StudyLevel::Masters, $student->studentProfile()->firstOrFail()->study_level);
    }

    public function test_profile_rejects_an_invalid_study_level(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->put(route('student.profile.update'), [
                'study_level' => 'phd',
                'currency' => 'GBP',
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasErrors('study_level');
        $this->assertDatabaseMissing('student_profiles', ['user_id' => $student->id]);
    }

    public function test_profile_rejects_a_budget_maximum_below_the_minimum(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->put(route('student.profile.update'), [
                'budget_min' => 1000,
                'budget_max' => 500,
                'currency' => 'GBP',
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasErrors('budget_max');
    }

    public function test_profile_rejects_a_salary_maximum_below_the_minimum(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->put(route('student.profile.update'), [
                'expected_salary_min' => 5000,
                'expected_salary_max' => 3000,
                'expected_salary_currency' => 'AUD',
                'currency' => 'GBP',
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasErrors('expected_salary_max');
    }
}
