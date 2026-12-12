<?php

namespace Tests\Feature;

use App\Models\StudentEducation;
use App\Models\StudentExperience;
use App\Models\StudentProfile;
use App\Models\StudentSkill;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudentProfileAssetsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_can_upload_a_profile_photo(): void
    {
        Storage::fake('public');
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.profile.photo.store'), [
                'photo' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHas('status', 'Profile photo updated.');

        $profile = $student->studentProfile()->firstOrFail();

        $this->assertNotNull($profile->avatar_path);
        Storage::disk('public')->assertExists($profile->avatar_path);
    }

    public function test_profile_photo_rejects_a_non_image_file(): void
    {
        Storage::fake('public');
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.profile.photo.store'), [
                'photo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasErrors('photo');
        $this->assertDatabaseMissing('student_profiles', ['user_id' => $student->id]);
    }

    public function test_replacing_a_profile_photo_deletes_the_old_file(): void
    {
        Storage::fake('public');
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create([
            'avatar_path' => 'student-avatars/'.$student->id.'/old.jpg',
        ]);
        Storage::disk('public')->put($profile->avatar_path, 'old photo');

        $this->actingAs($student)->post(route('student.profile.photo.store'), [
            'photo' => UploadedFile::fake()->image('new.jpg', 400, 400),
        ]);

        $profile->refresh();

        Storage::disk('public')->assertMissing('student-avatars/'.$student->id.'/old.jpg');
        Storage::disk('public')->assertExists($profile->avatar_path);
    }

    public function test_student_can_remove_a_profile_photo(): void
    {
        Storage::fake('public');
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create([
            'avatar_path' => 'student-avatars/'.$student->id.'/avatar.jpg',
        ]);
        Storage::disk('public')->put($profile->avatar_path, 'photo');

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->delete(route('student.profile.photo.destroy'));

        $response->assertRedirect(route('student.profile.edit'));

        $this->assertNull($profile->fresh()->avatar_path);
        Storage::disk('public')->assertMissing('student-avatars/'.$student->id.'/avatar.jpg');
    }

    public function test_student_can_upload_an_existing_resume(): void
    {
        Storage::fake('local');
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.resume.store'), [
                'resume' => UploadedFile::fake()->create('career-resume.pdf', 200, 'application/pdf'),
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHas('status', 'Existing resume uploaded.');

        $profile = $student->studentProfile()->firstOrFail();

        $this->assertSame('career-resume.pdf', $profile->resume_original_name);
        Storage::disk('local')->assertExists($profile->resume_path);
    }

    public function test_resume_upload_rejects_a_non_pdf_file(): void
    {
        Storage::fake('local');
        $student = User::factory()->student()->create();

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->post(route('student.resume.store'), [
                'resume' => UploadedFile::fake()->create('resume.txt', 20, 'text/plain'),
            ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasErrors('resume');
        $this->assertDatabaseMissing('student_profiles', ['user_id' => $student->id]);
    }

    public function test_student_can_download_an_uploaded_resume(): void
    {
        Storage::fake('local');
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create([
            'resume_path' => 'student-resumes/'.$student->id.'/resume.pdf',
            'resume_original_name' => 'career-resume.pdf',
        ]);
        Storage::disk('local')->put($profile->resume_path, '%PDF-1.4');

        $this->actingAs($student)
            ->get(route('student.resume.uploaded'))
            ->assertDownload('career-resume.pdf');
    }

    public function test_uploaded_resume_download_returns_not_found_without_a_file(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('student.resume.uploaded'))
            ->assertNotFound();
    }

    public function test_student_can_remove_an_uploaded_resume(): void
    {
        Storage::fake('local');
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create([
            'resume_path' => 'student-resumes/'.$student->id.'/resume.pdf',
            'resume_original_name' => 'resume.pdf',
        ]);
        Storage::disk('local')->put($profile->resume_path, '%PDF-1.4');

        $response = $this->actingAs($student)
            ->from(route('student.profile.edit'))
            ->delete(route('student.resume.destroy'));

        $response->assertRedirect(route('student.profile.edit'));

        $profile->refresh();

        $this->assertNull($profile->resume_path);
        $this->assertNull($profile->resume_original_name);
        Storage::disk('local')->assertMissing('student-resumes/'.$student->id.'/resume.pdf');
    }

    public function test_generated_resume_view_shows_expected_salary_instead_of_housing_budget(): void
    {
        $student = User::factory()->student()->create(['name' => 'Jane Student']);
        $profile = StudentProfile::factory()->for($student)->create([
            'expected_salary_min' => 3500,
            'expected_salary_max' => 4500,
            'expected_salary_currency' => 'AUD',
            'budget_min' => 700,
            'budget_max' => 1100,
            'currency' => 'GBP',
        ]);

        $this->view('student.resume.pdf', [
            'profile' => $profile->load(['experiences', 'educations', 'skills']),
            'user' => $student,
        ])
            ->assertSee('Expected salary')
            ->assertSee('AUD')
            ->assertSee('3,500')
            ->assertSee('4,500')
            ->assertDontSee('Housing budget');
    }

    public function test_generated_resume_hides_contact_details_when_requested(): void
    {
        $student = User::factory()->student()->create([
            'name' => 'Hidden Contact Student',
            'email' => 'hidden-contact@example.com',
        ]);
        $profile = StudentProfile::factory()->for($student)->create([
            'phone' => '+44 7700 900999',
            'city' => 'Leeds',
            'country' => 'United Kingdom',
        ]);

        $this->view('student.resume.pdf', [
            'profile' => $profile->load(['experiences', 'educations', 'skills']),
            'user' => $student,
            'showContact' => false,
        ])
            ->assertDontSee('hidden-contact@example.com')
            ->assertDontSee('+44 7700 900999')
            ->assertSee('Leeds');
    }

    public function test_generated_resume_shows_contact_details_by_default(): void
    {
        $student = User::factory()->student()->create([
            'name' => 'Visible Contact Student',
            'email' => 'visible-contact@example.com',
        ]);
        $profile = StudentProfile::factory()->for($student)->create([
            'phone' => '+44 7700 900888',
        ]);

        $this->view('student.resume.pdf', [
            'profile' => $profile->load(['experiences', 'educations', 'skills']),
            'user' => $student,
        ])
            ->assertSee('visible-contact@example.com')
            ->assertSee('+44 7700 900888');
    }

    public function test_student_can_download_a_generated_resume_pdf(): void
    {
        $student = User::factory()->student()->create(['name' => 'Jane Student']);
        StudentProfile::factory()
            ->for($student)
            ->complete()
            ->has(StudentExperience::factory(), 'experiences')
            ->has(StudentEducation::factory(), 'educations')
            ->has(StudentSkill::factory()->count(3), 'skills')
            ->create();

        $response = $this->actingAs($student)->get(route('student.resume.download'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertDownload('LivWork-resume-'.Str::slug($student->name).'.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
