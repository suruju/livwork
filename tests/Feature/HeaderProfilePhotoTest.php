<?php

namespace Tests\Feature;

use App\Models\HostProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HeaderProfilePhotoTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_jobseeker_header_shows_uploaded_photo(): void
    {
        $student = User::factory()->student()->create(['name' => 'Zoe Student']);
        StudentProfile::factory()->for($student)->create([
            'avatar_path' => 'student-avatars/'.$student->id.'/zoe.jpg',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url('student-avatars/'.$student->id.'/zoe.jpg'), false)
            ->assertDontSee('grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-brand-100', false);
    }

    public function test_jobseeker_without_photo_sees_initial_in_header(): void
    {
        $student = User::factory()->student()->create(['name' => 'Zoe Student']);
        StudentProfile::factory()->for($student)->create(['avatar_path' => null]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-brand-100', false)
            ->assertDontSee('/storage/student-avatars/');
    }

    public function test_employer_without_photo_support_sees_initial_in_header(): void
    {
        $employer = User::factory()->employer()->create(['name' => 'Erin Employer']);

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertOk()
            ->assertSee('grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-brand-100', false);
    }

    public function test_shared_residence_can_upload_photo_and_header_shows_it(): void
    {
        Storage::fake('public');

        $host = User::factory()->host()->create(['name' => 'Hana Host']);
        HostProfile::factory()->for($host)->create(['avatar_path' => null]);

        $this->actingAs($host)
            ->from(route('host.profile.edit'))
            ->post(route('host.profile.photo.store'), [
                'photo' => UploadedFile::fake()->image('hana.jpg'),
            ])
            ->assertRedirect(route('host.profile.edit'))
            ->assertSessionHas('status', 'Profile photo updated.');

        $profile = $host->hostProfile()->firstOrFail();
        $this->assertNotNull($profile->avatar_path);
        Storage::disk('public')->assertExists($profile->avatar_path);

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($profile->avatar_path), false);
    }

    public function test_shared_residence_can_remove_photo_and_header_falls_back_to_initial(): void
    {
        Storage::fake('public');

        $host = User::factory()->host()->create(['name' => 'Hana Host']);
        $profile = HostProfile::factory()->for($host)->create(['avatar_path' => null]);

        $this->actingAs($host)
            ->from(route('host.profile.edit'))
            ->post(route('host.profile.photo.store'), [
                'photo' => UploadedFile::fake()->image('hana.jpg'),
            ])
            ->assertRedirect(route('host.profile.edit'));

        $storedPath = $profile->fresh()->avatar_path;
        $this->assertNotNull($storedPath);

        $this->actingAs($host)
            ->from(route('host.profile.edit'))
            ->delete(route('host.profile.photo.destroy'))
            ->assertRedirect(route('host.profile.edit'))
            ->assertSessionHas('status', 'Profile photo removed.');

        $this->assertNull($profile->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($storedPath);

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-brand-100', false);
    }

    public function test_shared_residence_photo_must_be_an_image(): void
    {
        Storage::fake('public');

        $host = User::factory()->host()->create();
        HostProfile::factory()->for($host)->create(['avatar_path' => null]);

        $this->actingAs($host)
            ->from(route('host.profile.edit'))
            ->post(route('host.profile.photo.store'), [
                'photo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('host.profile.edit'))
            ->assertSessionHasErrors('photo');

        $this->assertNull($host->hostProfile()->firstOrFail()->avatar_path);
    }
}
