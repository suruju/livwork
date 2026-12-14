<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\AppointmentPaymentStatus;
use App\Enums\MeetingRequestStatus;
use App\Enums\UserRole;
use App\Models\AdminRole;
use App\Models\Application;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\JobMatch;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\AppointmentRefundedNotification;
use App\Notifications\AppointmentScheduledMailNotification;
use App\Notifications\AppointmentScheduledNotification;
use App\Notifications\CandidateShortlistedNotification;
use App\Notifications\InterviewStatusUpdatedNotification;
use App\Notifications\MeetingAppointmentRequestedMailNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use App\Notifications\MeetingRequestStatusNotification;
use App\Notifications\MeetingRequestSubmittedNotification;
use App\Services\CandidateAccess\CandidateUnlockPricing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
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

    public function test_shortlisting_after_a_scheduled_meeting_request_notifies_admins(): void
    {
        Queue::fake();
        Notification::fake();

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Newly Shortlisted', 80);
        $match->update(['shortlisted_at' => null]);
        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Scheduled]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Candidate shortlisted.');

        Notification::assertSentTo($admin, CandidateShortlistedNotification::class,
            fn (CandidateShortlistedNotification $n): bool => ! $n instanceof ShouldQueue
                && $n->toArray($admin)['meeting_request_id'] === $meetingRequest->id
                && $n->toArray($admin)['vacancy_id'] === $vacancy->id
                && $n->toArray($admin)['student_profile_id'] === $match->student_profile_id
                && str_contains($n->toArray($admin)['message'], 'Acme Labs shortlisted Newly Shortlisted for Project Manager'));

        Notification::assertSentToTimes($admin, CandidateShortlistedNotification::class, 1);
        Notification::assertNotSentTo($employer, CandidateShortlistedNotification::class);
        Notification::assertNotSentTo($match->studentProfile->user, CandidateShortlistedNotification::class);

        // Removing the candidate from the shortlist is silent.
        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Candidate removed from the shortlist.');

        Notification::assertSentToTimes($admin, CandidateShortlistedNotification::class, 1);
    }

    public function test_shortlisting_without_a_scheduled_meeting_request_does_not_notify_admins(): void
    {
        Queue::fake();
        Notification::fake();

        foreach ([null, MeetingRequestStatus::Pending, MeetingRequestStatus::Declined] as $status) {
            [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
            $match = $this->shortlistedMatch($vacancy, 'Quietly Shortlisted', 80);
            $match->update(['shortlisted_at' => null]);
            $vacancy->update([
                'preview_student_profile_id' => $match->student_profile_id,
                'preview_student_profile_ids' => [$match->student_profile_id],
            ]);

            if ($status !== null) {
                MeetingRequest::factory()
                    ->for($vacancy)
                    ->for($vacancy->company)
                    ->create(['requested_by' => $employer->id, 'status' => $status]);
            }

            $this->actingAs($employer)
                ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
                ->assertRedirect()
                ->assertSessionHas('status', 'Candidate shortlisted.');

            Notification::assertNotSentTo($admin, CandidateShortlistedNotification::class);
        }
    }

    public function test_shortlist_notification_appears_in_the_admin_bell(): void
    {
        // Real sends (no Notification::fake): the database-only, non-queued
        // notification must land synchronously so the bell shows it at once.
        Queue::fake();

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Bell Shortlist Candidate', 80);
        $match->update(['shortlisted_at' => null]);
        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Scheduled]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'type' => CandidateShortlistedNotification::class,
            'notifiable_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.index'))
            ->assertOk()
            ->assertSee('shortlisted Bell Shortlist Candidate for');
    }

    public function test_shortlisting_an_applicant_after_a_scheduled_meeting_request_notifies_admins(): void
    {
        Notification::fake();

        app(CandidateUnlockPricing::class)->updateApplicantFreePreviewLimit(1);

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();

        $student = User::factory()->student()->create(['name' => 'Applicant Shortlisted']);
        $profile = StudentProfile::factory()->for($student)->create();
        $application = Application::factory()
            ->for($vacancy)
            ->for($profile, 'studentProfile')
            ->create([
                'status' => ApplicationStatus::Submitted,
                'cover_letter' => 'I would love to join your team.',
            ]);

        MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Scheduled]);

        $this->actingAs($employer)
            ->post(route('employer.applications.shortlist', $application))
            ->assertRedirect()
            ->assertSessionHas('status', 'Candidate shortlisted.');

        Notification::assertSentTo($admin, CandidateShortlistedNotification::class,
            fn (CandidateShortlistedNotification $n): bool => $n->toArray($admin)['student_profile_id'] === $profile->id
                && str_contains($n->toArray($admin)['message'], 'shortlisted Applicant Shortlisted for'));

        Notification::assertNotSentTo($student, CandidateShortlistedNotification::class);
        Notification::assertNotSentTo($employer, CandidateShortlistedNotification::class);
    }

    public function test_shortlist_notification_only_reaches_admins_with_the_meeting_segment(): void
    {
        Queue::fake();
        Notification::fake();

        $superAdmin = User::factory()->admin()->create();
        $meetingStaff = $this->staffWithSegments(['meeting_requests' => 'manage']);
        $billingStaff = $this->staffWithSegments(['billing' => 'manage']);

        [$employer, $vacancy] = $this->employerVacancy();

        $match = $this->shortlistedMatch($vacancy, 'Segment Shortlisted', 80);
        $match->update(['shortlisted_at' => null]);
        $vacancy->update([
            'preview_student_profile_id' => $match->student_profile_id,
            'preview_student_profile_ids' => [$match->student_profile_id],
        ]);

        MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Scheduled]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.shortlist', [$vacancy, $match->studentProfile]))
            ->assertRedirect();

        Notification::assertSentTo($superAdmin, CandidateShortlistedNotification::class);
        Notification::assertSentTo($meetingStaff, CandidateShortlistedNotification::class);
        Notification::assertNotSentTo($billingStaff, CandidateShortlistedNotification::class);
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

    public function test_notifying_a_candidate_sends_the_bell_notification_and_a_queued_email(): void
    {
        Notification::fake();

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Notify Me', 80);
        $student = $match->studentProfile->user;

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Pending]);

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $match->student_profile_id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Appointment request sent to Notify Me.');

        // Header bell: synchronous database notification.
        Notification::assertSentTo($student, MeetingAppointmentRequestedNotification::class);
        Notification::assertSentToTimes($student, MeetingAppointmentRequestedNotification::class, 1);

        // Email: separate queued, mail-only notification.
        Notification::assertSentTo($student, MeetingAppointmentRequestedMailNotification::class,
            function (MeetingAppointmentRequestedMailNotification $n) use ($student): bool {
                $mail = $n->toMail($student);

                return $n instanceof ShouldQueue
                    && $n->via($student) === ['mail']
                    && $mail->subject === 'Appointment request'
                    && $mail->actionUrl === route('student.appointments.index')
                    && collect($mail->introLines)->contains(
                        fn (string $line): bool => str_contains($line, 'You have an appointment request for Project Manager at Acme Labs.'),
                    );
            });

        Notification::assertSentToTimes($student, MeetingAppointmentRequestedMailNotification::class, 1);
        Notification::assertNotSentTo($employer, MeetingAppointmentRequestedMailNotification::class);
        Notification::assertNotSentTo($employer, MeetingAppointmentRequestedNotification::class);
    }

    public function test_notifying_a_candidate_twice_sends_bell_and_email_only_once(): void
    {
        // Real sends: the duplicate guard reads the database row, which a
        // notification fake would never write. Queue::fake() only absorbs
        // the queued mail job (and observer jobs); the bell row is sync.
        Queue::fake();

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Once Notify', 80);
        $student = $match->studentProfile->user;

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Pending]);

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $match->student_profile_id,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $match->student_profile_id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Once Notify has already been notified.');

        $this->assertSame(1, $student->notifications()
            ->where('type', MeetingAppointmentRequestedNotification::class)
            ->count());

        Queue::assertPushed(SendQueuedNotifications::class,
            fn (SendQueuedNotifications $job): bool => $job->notification instanceof MeetingAppointmentRequestedMailNotification);
    }

    public function test_notifying_a_candidate_creates_the_bell_row_immediately_and_queues_the_email(): void
    {
        // No Notification::fake: the synchronous database notification must
        // land at once (bell + Pending appointments depend on its row),
        // while the mail notification is queued behind it.
        Queue::fake();

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Bell Notify Candidate', 80);
        $student = $match->studentProfile->user;

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Pending]);

        $this->actingAs($admin)
            ->post(route('admin.meeting-requests.notify', $meetingRequest), [
                'student_profile_id' => $match->student_profile_id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'type' => MeetingAppointmentRequestedNotification::class,
            'notifiable_id' => $student->id,
        ]);

        Queue::assertPushed(SendQueuedNotifications::class);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('appointment request for Project Manager at Acme Labs');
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

        Notification::assertSentTo($employer, AppointmentScheduledMailNotification::class);
        Notification::assertSentTo($admin, AppointmentScheduledMailNotification::class);
        Notification::assertNotSentTo($student, AppointmentScheduledMailNotification::class);
    }

    public function test_scheduling_creates_bell_rows_immediately_for_employer_and_admin_and_queues_the_email(): void
    {
        // Real sends (no Notification::fake): with the queue faked, the
        // synchronous database notifications must still land at once for
        // both the employer and the admin, and only the mail is queued.
        Queue::fake();

        [$employer, $vacancy, $admin] = $this->employerVacancyWithAdmin();
        $match = $this->shortlistedMatch($vacancy, 'Paid Bell Candidate', 80);
        $student = $match->studentProfile->user;

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($vacancy->company)
            ->create(['requested_by' => $employer->id, 'status' => MeetingRequestStatus::Scheduled]);

        $student->notify(new MeetingAppointmentRequestedNotification($meetingRequest));
        $notification = $student->notifications()->firstOrFail();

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

        $this->assertDatabaseHas('notifications', [
            'type' => AppointmentScheduledNotification::class,
            'notifiable_id' => $employer->id,
        ]);
        $this->assertDatabaseHas('notifications', [
            'type' => AppointmentScheduledNotification::class,
            'notifiable_id' => $admin->id,
        ]);

        Queue::assertPushed(SendQueuedNotifications::class,
            fn (SendQueuedNotifications $job): bool => $job->notification instanceof AppointmentScheduledMailNotification);

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertOk()
            ->assertSee('scheduled an interview for Project Manager');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('scheduled an interview for Project Manager');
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

    /**
     * @param  array<string, string>  $segments
     */
    private function staffWithSegments(array $segments): User
    {
        $role = AdminRole::factory()->create(['segments' => $segments]);

        return User::factory()->admin()->create(['staff_role_id' => $role->id]);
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
