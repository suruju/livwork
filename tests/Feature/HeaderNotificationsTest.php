<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\MeetingRequest;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\AppointmentRejectedNotification;
use App\Notifications\AppointmentReminderNotification;
use App\Notifications\AppointmentScheduledNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class HeaderNotificationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_does_not_see_notification_bell(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Notifications');
    }

    public function test_student_sees_unread_count_and_latest_unread_notifications(): void
    {
        [$student, $meetingRequest] = $this->appointmentActors();
        $first = $this->notificationRow($student, 'Appointment slot A opened.', $meetingRequest, now()->subMinutes(5));
        $second = $this->notificationRow($student, 'Appointment slot B opened.', $meetingRequest, now()->subMinutes(1));
        $this->notificationRow($student, 'An already read update.', $meetingRequest, now()->subHour(), read: true);

        $this->actingAs($student)
            ->get('/')
            ->assertOk()
            ->assertSee('2 unread notifications')
            ->assertSee('Appointment slot A opened.')
            ->assertSee('Appointment slot B opened.')
            ->assertDontSee('An already read update.')
            ->assertSee(route('notifications.read', $first->id), false)
            ->assertSee(route('notifications.read', $second->id), false);
    }

    public function test_bell_shows_at_most_ten_latest_unread_notifications(): void
    {
        [$student, $meetingRequest] = $this->appointmentActors();

        for ($i = 1; $i <= 12; $i++) {
            $this->notificationRow(
                $student,
                sprintf('Update-%02d', $i),
                $meetingRequest,
                now()->subMinutes(20 - $i),
            );
        }

        $this->actingAs($student)
            ->get('/')
            ->assertOk()
            ->assertSee('12 unread notifications')
            ->assertSee('>Update-12<', false)
            ->assertSee('>Update-03<', false)
            ->assertDontSee('>Update-02<', false)
            ->assertDontSee('>Update-01<', false)
            ->assertSee('+ 2 more unread notifications');
    }

    public function test_clicking_notification_marks_it_read_and_redirects_student(): void
    {
        [$student, $meetingRequest] = $this->appointmentActors();
        $student->notify(new MeetingAppointmentRequestedNotification($meetingRequest));
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('student.appointments.index'));

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($student)
            ->get('/')
            ->assertOk()
            ->assertSee('No unread notifications');
    }

    public function test_clicking_rejected_notification_redirects_employer_to_candidates(): void
    {
        [$student, $meetingRequest, $employer] = $this->appointmentActors();
        $employer->notify(new AppointmentRejectedNotification($meetingRequest, $student, 'Schedule conflict.'));
        $notification = $employer->notifications()->firstOrFail();

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertOk()
            ->assertSee('rejected the interview appointment');

        $this->actingAs($employer)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('employer.vacancies.candidates.index', $meetingRequest->vacancy_id));
    }

    public function test_clicking_rejected_notification_redirects_admin_to_meeting_request(): void
    {
        [$student, $meetingRequest, $employer, $admin] = $this->appointmentActors();
        $admin->notify(new AppointmentRejectedNotification($meetingRequest, $student, null));
        $notification = $admin->notifications()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('admin.meeting-requests.show', $meetingRequest));
    }

    public function test_clicking_reminder_redirects_employer_to_scheduled_tab(): void
    {
        [$student, $meetingRequest, $employer] = $this->appointmentActors();
        $notification = $this->notificationRow(
            $employer,
            'Reminder: your meeting is scheduled soon.',
            $meetingRequest,
            now(),
            type: AppointmentReminderNotification::class,
        );

        $this->actingAs($employer)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('employer.vacancies.candidates.index', [$meetingRequest->vacancy_id, 'tab' => 'scheduled']));
    }

    public function test_clicking_scheduled_notification_redirects_employer_to_scheduled_tab(): void
    {
        [$student, $meetingRequest, $employer] = $this->appointmentActors();
        $notification = $this->notificationRow(
            $employer,
            'Interview scheduled.',
            $meetingRequest,
            now(),
            type: AppointmentScheduledNotification::class,
        );

        $this->actingAs($employer)
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('employer.vacancies.candidates.index', [$meetingRequest->vacancy_id, 'tab' => 'scheduled']));
    }

    public function test_mark_all_as_read_clears_unread_notifications(): void
    {
        [$student, $meetingRequest] = $this->appointmentActors();
        $this->notificationRow($student, 'First update.', $meetingRequest, now()->subMinutes(3));
        $this->notificationRow($student, 'Second update.', $meetingRequest, now()->subMinutes(1));

        $this->actingAs($student)
            ->from('/')
            ->post(route('notifications.readAll'))
            ->assertRedirect('/')
            ->assertSessionHas('status', 'All notifications marked as read.');

        $this->assertSame(0, $student->unreadNotifications()->count());
    }

    public function test_student_cannot_mark_another_users_notification_as_read(): void
    {
        [$student, $meetingRequest] = $this->appointmentActors();
        $notification = $this->notificationRow($student, 'Private update.', $meetingRequest, now());
        $other = User::factory()->student()->create();

        $this->actingAs($other)
            ->post(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_shared_residence_sees_bell_with_empty_state(): void
    {
        $host = User::factory()->host()->create();

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('Notifications')
            ->assertSee('No unread notifications');
    }

    public function test_mobile_bell_is_hidden_on_desktop(): void
    {
        $host = User::factory()->host()->create();

        // The mobile instance must carry md:hidden in the same class attribute
        // as `relative`, otherwise browsers ignore it and both bells render.
        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('class="relative md:hidden"', false);
    }

    /**
     * @return array{User, MeetingRequest, User, User}
     */
    private function appointmentActors(): array
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create(['name' => 'Acme Labs']);
        $vacancy = Vacancy::factory()->for($company)->published()->create(['title' => 'Project Manager']);
        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);

        $student = User::factory()->student()->create();
        $admin = User::factory()->admin()->create();

        return [$student, $meetingRequest, $employer, $admin];
    }

    private function notificationRow(User $user, string $message, MeetingRequest $meetingRequest, \DateTimeInterface $createdAt, string $type = MeetingAppointmentRequestedNotification::class, bool $read = false): DatabaseNotification
    {
        $notification = new DatabaseNotification;
        $notification->forceFill([
            'id' => (string) Str::uuid(),
            'type' => $type,
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => [
                'message' => $message,
                'meeting_request_id' => $meetingRequest->id,
                'vacancy_id' => $meetingRequest->vacancy_id,
                'company_id' => $meetingRequest->company_id,
            ],
            'read_at' => $read ? $createdAt : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
        $notification->save();

        return $notification;
    }
}
