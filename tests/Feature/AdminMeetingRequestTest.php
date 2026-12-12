<?php

namespace Tests\Feature;

use App\Enums\MeetingRequestStatus;
use App\Models\Company;
use App\Models\JobMatch;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\MeetingAppointmentRequestedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminMeetingRequestTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_admin_can_review_meeting_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $this->meetingRequest();

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.index'))
            ->assertOk()
            ->assertSee('Mia Meeting')
            ->assertSee('Acme Labs')
            ->assertSee('Project Manager')
            ->assertSee('Pending');
    }

    public function test_non_admins_cannot_review_meeting_requests(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('admin.meeting-requests.index'))
            ->assertForbidden();
    }

    public function test_admin_can_mark_a_meeting_request_as_scheduled(): void
    {
        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest();

        $indexUrl = route('admin.meeting-requests.index');

        $this->actingAs($admin)
            ->from($indexUrl)
            ->patch(route('admin.meeting-requests.schedule', $meetingRequest))
            ->assertRedirect($indexUrl)
            ->assertSessionHas('status', 'Meeting request marked as scheduled.');

        $meetingRequest->refresh();

        $this->assertSame(MeetingRequestStatus::Scheduled, $meetingRequest->status);
        $this->assertNotNull($meetingRequest->scheduled_at);
    }

    public function test_admin_can_decline_and_reopen_a_meeting_request(): void
    {
        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest();

        $indexUrl = route('admin.meeting-requests.index');

        $this->actingAs($admin)
            ->from($indexUrl)
            ->patch(route('admin.meeting-requests.decline', $meetingRequest))
            ->assertRedirect($indexUrl);

        $this->assertSame(MeetingRequestStatus::Declined, $meetingRequest->fresh()->status);

        $this->actingAs($admin)
            ->from($indexUrl)
            ->patch(route('admin.meeting-requests.reopen', $meetingRequest))
            ->assertRedirect($indexUrl);

        $this->assertSame(MeetingRequestStatus::Pending, $meetingRequest->fresh()->status);
    }

    public function test_admin_can_view_the_shortlisted_candidates_for_a_meeting_request(): void
    {
        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest();

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.show', $meetingRequest))
            ->assertOk()
            ->assertSee('Mia Meeting')
            ->assertSee('Project Manager')
            ->assertSee('Notify');
    }

    public function test_admin_can_notify_a_shortlisted_candidate(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest();
        $profile = $meetingRequest->vacancy->jobMatches()->shortlisted()->first()->studentProfile;

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $profile->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Appointment request sent to Mia Meeting.');

        Notification::assertSentTo($profile->user, MeetingAppointmentRequestedNotification::class);

        $this->assertSame(MeetingRequestStatus::Scheduled, $meetingRequest->fresh()->status);
        $this->assertNotNull($meetingRequest->fresh()->scheduled_at);
    }

    public function test_admin_cannot_notify_a_candidate_who_is_not_shortlisted(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest();
        $otherProfile = StudentProfile::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $otherProfile->id,
            ])
            ->assertNotFound();

        Notification::assertNothingSent();
    }

    public function test_notified_candidate_shows_notified_on_the_appointment_page(): void
    {
        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest();
        $profile = $meetingRequest->vacancy->jobMatches()->shortlisted()->first()->studentProfile;

        $profile->user->notify(new MeetingAppointmentRequestedNotification($meetingRequest));

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.show', $meetingRequest))
            ->assertOk()
            ->assertSee('Mia Meeting')
            ->assertSee('Notified');
    }

    public function test_admin_cannot_notify_the_same_candidate_twice(): void
    {
        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest();
        $profile = $meetingRequest->vacancy->jobMatches()->shortlisted()->first()->studentProfile;

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $profile->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Appointment request sent to Mia Meeting.');

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $profile->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Mia Meeting has already been notified.');

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_scheduled_request_appointment_page_still_shows_pending_candidates(): void
    {
        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest()->fresh();
        $meetingRequest->update(['status' => MeetingRequestStatus::Scheduled, 'scheduled_at' => now()]);

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.show', $meetingRequest))
            ->assertOk()
            ->assertSee('Mia Meeting')
            ->assertSee('Still pending')
            ->assertSee('Pending');

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.show', [$meetingRequest, 'filter' => 'pending']))
            ->assertOk()
            ->assertSee('Mia Meeting');

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.show', [$meetingRequest, 'filter' => 'notified']))
            ->assertOk()
            ->assertSee('No candidates notified yet');
    }

    public function test_declined_request_cannot_notify_candidates(): void
    {
        $admin = User::factory()->admin()->create();
        $meetingRequest = $this->meetingRequest()->fresh();
        $meetingRequest->update(['status' => MeetingRequestStatus::Declined]);
        $profile = $meetingRequest->vacancy->jobMatches()->shortlisted()->first()->studentProfile;

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.show', $meetingRequest))
            ->assertOk()
            ->assertSee('This meeting request was declined.');

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $profile->id,
            ])
            ->assertForbidden();
    }

    private function meetingRequest(): MeetingRequest
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create(['name' => 'Acme Labs']);
        $vacancy = Vacancy::factory()->for($company)->published()->create(['title' => 'Project Manager']);
        $student = User::factory()->student()->create(['name' => 'Mia Meeting']);
        $profile = StudentProfile::factory()->for($student)->create();

        JobMatch::factory()
            ->for($vacancy)
            ->for($profile, 'studentProfile')
            ->create(['score' => 80, 'shortlisted_at' => now()]);

        return MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);
    }
}
