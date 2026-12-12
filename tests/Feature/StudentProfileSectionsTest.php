<?php

namespace Tests\Feature;

use App\Models\StudentEducation;
use App\Models\StudentExperience;
use App\Models\StudentProfile;
use App\Models\StudentSkill;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class StudentProfileSectionsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_can_add_work_experience(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.experiences.store'), [
                'title' => 'Campus ambassador',
                'company' => 'LivWork',
                'location' => 'Manchester',
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-01',
                'description' => 'Helped new students settle in.',
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHas('status', 'Experience added.');

        $this->assertDatabaseHas('student_experiences', [
            'title' => 'Campus ambassador',
            'company' => 'LivWork',
        ]);

        $this->assertFalse(StudentExperience::query()->firstOrFail()->is_current);
    }

    public function test_current_experience_clears_the_end_date(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('student.experiences.store'), [
            'title' => 'Retail assistant',
            'company' => 'Campus Store',
            'start_date' => '2025-01-01',
            'end_date' => '2025-06-01',
            'is_current' => '1',
        ]);

        $experience = StudentExperience::query()->firstOrFail();

        $this->assertTrue($experience->is_current);
        $this->assertNull($experience->end_date);
    }

    public function test_experience_rejects_an_end_date_before_the_start_date(): void
    {
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.experiences.store'), [
                'title' => 'Retail assistant',
                'company' => 'Campus Store',
                'start_date' => '2025-06-01',
                'end_date' => '2025-01-01',
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('student_experiences', 0);
    }

    public function test_student_can_update_work_experience(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $experience = StudentExperience::factory()->for($profile)->create(['title' => 'Old title']);

        $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->put(route('student.experiences.update', $experience), [
                'title' => 'New title',
                'company' => $experience->company,
                'start_date' => $experience->start_date->format('Y-m-d'),
                'description' => 'Updated responsibilities.',
            ])
            ->assertRedirect(route('student.profile.edit'));

        $this->assertSame('New title', $experience->fresh()->title);
    }

    public function test_student_cannot_update_another_students_experience(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create();
        $experience = StudentExperience::factory()->create(['title' => 'Protected title']);

        $this->actingAs($student)
            ->put(route('student.experiences.update', $experience), [
                'title' => 'Hijacked title',
                'company' => 'Hijacked company',
                'start_date' => '2025-01-01',
            ])
            ->assertNotFound();

        $this->assertSame('Protected title', $experience->fresh()->title);
    }

    public function test_student_can_delete_work_experience(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $experience = StudentExperience::factory()->for($profile)->create();

        $this->actingAs($student)
            ->delete(route('student.experiences.destroy', $experience))
            ->assertRedirect();

        $this->assertModelMissing($experience);
    }

    public function test_student_can_add_education(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)->post(route('student.educations.store'), [
            'institution' => 'University of Manchester',
            'degree' => 'MSc Computer Science',
            'field_of_study' => 'Computer Science',
            'location' => 'Manchester',
            'start_date' => '2025-09-01',
            'end_date' => '2026-09-01',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_educations', [
            'institution' => 'University of Manchester',
            'degree' => 'MSc Computer Science',
        ]);

        $this->assertFalse(StudentEducation::query()->firstOrFail()->is_current);
    }

    public function test_student_can_update_education(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $education = StudentEducation::factory()->for($profile)->create(['degree' => 'BSc Old']);

        $this->actingAs($student)->put(route('student.educations.update', $education), [
            'institution' => $education->institution,
            'degree' => 'MSc New',
            'start_date' => $education->start_date->format('Y-m-d'),
        ])->assertRedirect();

        $this->assertSame('MSc New', $education->fresh()->degree);
    }

    public function test_student_cannot_update_another_students_education(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create();
        $education = StudentEducation::factory()->create(['degree' => 'Protected degree']);

        $this->actingAs($student)->put(route('student.educations.update', $education), [
            'institution' => 'Hijacked University',
            'degree' => 'Hijacked degree',
            'start_date' => '2025-01-01',
        ])->assertNotFound();

        $this->assertSame('Protected degree', $education->fresh()->degree);
    }

    public function test_student_can_delete_education(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $education = StudentEducation::factory()->for($profile)->create();

        $this->actingAs($student)
            ->delete(route('student.educations.destroy', $education))
            ->assertRedirect();

        $this->assertModelMissing($education);
    }

    public function test_student_can_add_a_skill(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->post(route('student.skills.store'), ['name' => 'Customer service'])
            ->assertRedirect();

        $this->assertDatabaseHas('student_skills', ['name' => 'Customer service']);
    }

    public function test_skill_names_must_be_unique_for_the_profile(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        StudentSkill::factory()->for($profile)->create(['name' => 'Customer service']);

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.skills.store'), ['name' => 'Customer service']);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('student_skills', 1);
    }

    public function test_student_can_update_and_delete_a_skill(): void
    {
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();
        $skill = StudentSkill::factory()->for($profile)->create(['name' => 'Old skill']);

        $this->actingAs($student)
            ->put(route('student.skills.update', $skill), ['name' => 'New skill'])
            ->assertRedirect();

        $this->assertSame('New skill', $skill->fresh()->name);

        $this->actingAs($student)
            ->delete(route('student.skills.destroy', $skill))
            ->assertRedirect();

        $this->assertModelMissing($skill);
    }

    public function test_student_cannot_update_another_students_skill(): void
    {
        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create();
        $skill = StudentSkill::factory()->create(['name' => 'Protected skill']);

        $this->actingAs($student)
            ->put(route('student.skills.update', $skill), ['name' => 'Hijacked skill'])
            ->assertNotFound();

        $this->assertSame('Protected skill', $skill->fresh()->name);
    }
}
