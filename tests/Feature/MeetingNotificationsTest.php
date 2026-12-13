<?php

namespace Tests\Feature;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\MeetingRequestStatus;
use App\Enums\UserRole;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\JobMatch;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\AppointmentRefundedNotification;
use App\Notifications\AppointmentScheduledNotification;
use App\Notifications\InterviewStatusUpdatedNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use App\Notifications\MeetingRequestStatusNotification;
use App\Notifications\MeetingRequestSubmittedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MeetingNotificationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employer_meeting_request_notifies_admins_once(): void
    {
        Notification::fake();

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $this->shortlistedMatch($vacancy, 'Shortlisted Candidate', 80);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.meeting', $vacancy))
            ->assertRedirect()
            ->assertSessionHas('status', 'Meeting request sent to the admin.');

        Notification::assertSentTo($admin, MeetingRequestSubmittedNotification::class,
            fn (MeetingRequestSubmittedNotification $n): bool => str_contains($n->toArray($admin)['message'], 'requested a meeting with shortlisted candidates')
                && $n->toArray($admin)['vacancy_id'] === $vacancy->id);

        Notification::assertSentToTimes($admin, MeetingRequestSubmittedNotification::class, 1);
        Notification::assertNotSentTo($employer, MeetingRequestSubmittedNotification::class);

        // A repeat request while pending is not a new update: no re-notification.
        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.meeting', $vacancy))
            ->assertRedirect();

        Notification::assertSentToTimes($admin, MeetingRequestSubmittedNotification::class, 1);
    }

    public function test_employer_meeting_request_appears_in_the_admin_notification_bell(): void
    {
        // Real sends (no Notification::fake): the queued database channel
        // runs on the sync queue and must land in the admin's notifications.
        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $this->shortlistedMatch($vacancy, 'Bell Candidate', 80);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.meeting', $vacancy))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'type' => MeetingRequestSubmittedNotification::class,
            'notifiable_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.index'))
            ->assertOk()
            ->assertSee('requested a meeting with shortlisted candidates');
    }

    public function test_admin_meeting_status_changes_notify_the_employer(): void
    {
        Notification::fake();

        [$employer, $vacancy] = $this->employerVacancy();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Pending]);

        $this->actingAs($admin)
            ->patch(route('admin.meeting-requests.decline', $meetingRequest))
            ->assertRedirect();

        Notification::assertSentTo($employer, MeetingRequestStatusNotification::class,
            fn (MeetingRequestStatusNotification $n): bool => $n->toArray($employer)['status'] === 'declined'
                && str_contains($n->toArray($employer)['message'], 'was declined'));

        $this->actingAs($admin)
            ->patch(route('admin.meeting-requests.reopen', $meetingRequest))
            ->assertRedirect();

        Notification::assertSentTo($employer, MeetingRequestStatusNotification::class,
            fn (MeetingRequestStatusNotification $n): bool => $n->toArray($employer)['status'] === 'pending');

        $this->actingAs($admin)
            ->patch(route('admin.meeting-requests.schedule', $meetingRequest))
            ->assertRedirect();

        Notification::assertSentTo($employer, MeetingRequestStatusNotification::class,
            fn (MeetingRequestStatusNotification $n): bool => $n->toArray($employer)['status'] === 'scheduled');

        Notification::assertSentToTimes($employer, MeetingRequestStatusNotification::class, 3);
        Notification::assertNotSentTo($admin, MeetingRequestStatusNotification::class);
    }

    public function test_admin_notifying_first_candidate_notifies_employer_of_scheduled_status(): void
    {
        Notification::fake();

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Notify Me', 80);

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Pending]);

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $match->student_profile_id,
            ])
            ->assertRedirect();

        Notification::assertSentTo($match->studentProfile->user, MeetingAppointmentRequestedNotification::class);

        Notification::assertSentTo($employer, MeetingRequestStatusNotification::class,
            fn (MeetingRequestStatusNotification $n): bool => $n->toArray($employer)['status'] === 'scheduled');
    }

    public function test_interview_status_updates_notify_jobseeker_and_admins_only_when_changed(): void
    {
        Notification::fake();

        [$employer, $vacancy, $admin, $payment] = $this->paidAppointment();

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.scheduled-status', [$vacancy, $payment->studentProfile]), [
                'interview_status' => 'denied',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Record updated.');

        Notification::assertSentTo($payment->user, InterviewStatusUpdatedNotification::class,
            fn (InterviewStatusUpdatedNotification $n): bool => str_contains($n->toArray($payment->user)['message'], 'did not select you'));
        Notification::assertSentTo($admin, InterviewStatusUpdatedNotification::class,
            fn (InterviewStatusUpdatedNotification $n): bool => $n->toArray($admin)['interview_status'] === 'denied');
        Notification::assertNotSentTo($employer, InterviewStatusUpdatedNotification::class);

        // Re-saving the same status is not an update.
        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.scheduled-status', [$vacancy, $payment->studentProfile]), [
                'interview_status' => 'denied',
            ])
            ->assertRedirect();

        Notification::assertSentToTimes($payment->user, InterviewStatusUpdatedNotification::class, 1);
    }

    public function test_admin_refund_notifies_the_jobseeker(): void
    {
        Notification::fake();

        [$employer, $vacancy, $admin, $payment] = $this->paidAppointment(interviewStatus: 'denied');
        $payment->update(['gateway_mode' => 'demo']);

        $this->actingAs($admin)
            ->from(route('admin.refunds.index', ['segment' => 'pending']))
            ->patch(route('admin.refunds.refund', $payment))
            ->assertRedirect();

        $this->assertSame(AppointmentPaymentStatus::RefundedPartial, $payment->fresh()->status);

        Notification::assertSentTo($payment->user, AppointmentRefundedNotification::class,
            fn (AppointmentRefundedNotification $n): bool => $n->toArray($payment->user)['refund_amount'] === 'USD 65.00'
                && str_contains($n->toArray($payment->user)['message'], 'has been refunded'));
    }

    public function test_scheduling_a_meeting_also_notifies_admins(): void
    {
        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Scheduling Candidate', 80);
        $student = $match->studentProfile->user;

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Scheduled]);

        $student->notify(new MeetingAppointmentRequestedNotification($meetingRequest));
        $notification = $student->notifications()->firstOrFail();

        Notification::fake();

        $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'paypal',
                'scheduled_for' => now()->addWeek()->format('Y-m-d\TH:i'),
                'agreed' => '1',
            ])
            ->assertRedirect();

        $payment = AppointmentPayment::query()->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.appointments.payments.demo.approve', $payment))
            ->assertRedirect(route('student.appointments.index'));

        Notification::assertSentTo($employer, AppointmentScheduledNotification::class);
        Notification::assertSentTo($admin, AppointmentScheduledNotification::class);
        Notification::assertNotSentTo($student, AppointmentScheduledNotification::class);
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

    /**
     * @return array{User, Vacancy, User}
     */
    private function employerVacancyWithAdmin(): array
    {
        [$employer, $vacancy] = $this->employerVacancy();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        return [$employer, $vacancy, $admin];
    }

    private function shortlistedMatch(Vacancy $vacancy, string $name, int $score): JobMatch
    {
        $student = User::factory()->student()->create(['name' => $name]);
        $profile = StudentProfile::factory()->for($student)->create();

        return $vacancy->jobMatches()->updateOrCreate(
            ['student_profile_id' => $profile->id],
            [
                'score' => $score,
                'breakdown' => [],
                'calculated_at' => now(),
                'shortlisted_at' => now(),
            ],
        );
    }

    /**
     * @return array{User, Vacancy, User, AppointmentPayment}
     */
    private function paidAppointment(string $interviewStatus = 'pending'): array
    {
        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Paid Candidate', 80);

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Scheduled]);

        $payment = AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($vacancy->company)
            ->for($match->studentProfile, 'studentProfile')
            ->for($match->studentProfile->user, 'user')
            ->paid()
            ->create([
                'gateway' => 'paypal',
                'gateway_mode' => 'demo',
                'interview_status' => $interviewStatus,
            ]);

        return [$employer, $vacancy, $admin, $payment];
    }
}
