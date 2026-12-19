<?php

namespace Tests\Feature;

use App\Enums\AppointmentPaymentStatus;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\JobMatch;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\AppointmentMessageReceivedNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AppointmentChatTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_employer_chat_is_available_from_the_scheduled_tab_and_notifies_the_job_seeker(): void
    {
        [$employer, $vacancy, $profile, $payment, $student] = $this->scheduledAppointment();

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
            ->assertOk()
            ->assertSee('Chat')
            ->assertSee(route('employer.appointments.chat', $payment));

        $this->actingAs($employer)
            ->get(route('employer.appointments.chat', $payment))
            ->assertOk()
            ->assertSee($student->name)
            ->assertSee(__('No messages yet'));

        $this->actingAs($employer)
            ->post(route('employer.appointments.messages.store', $payment), [
                'body' => 'Can you confirm you are available at 10am?',
            ])
            ->assertRedirect(route('employer.appointments.chat', $payment))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('appointment_messages', [
            'appointment_payment_id' => $payment->id,
            'sender_id' => $employer->id,
            'body' => 'Can you confirm you are available at 10am?',
        ]);

        $notification = $student->notifications()
            ->where('type', AppointmentMessageReceivedNotification::class)
            ->first();

        $this->assertNotNull($notification);
        $this->assertNull($notification->read_at);
        $this->assertSame($payment->id, $notification->data['appointment_payment_id']);
        $this->assertStringContainsString('sent you a message about your interview', $notification->data['message']);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('sent you a message about your interview');

        $this->actingAs($student)
            ->post(route('notifications.read', $notification))
            ->assertRedirect(route('student.appointments.chat', $payment));

        $this->actingAs($student)
            ->get(route('student.appointments.chat', $payment))
            ->assertOk()
            ->assertSee('Can you confirm you are available at 10am?');
    }

    public function test_job_seeker_reply_notifies_the_employer_and_links_to_the_employer_chat(): void
    {
        [$employer, $vacancy, $profile, $payment, $student] = $this->scheduledAppointment();

        $this->actingAs($student)
            ->get(route('student.appointments.index'))
            ->assertOk()
            ->assertSee(route('student.appointments.chat', $payment));

        $this->actingAs($student)
            ->post(route('student.appointments.messages.store', $payment), [
                'body' => 'Yes, 10am works for me.',
            ])
            ->assertRedirect(route('student.appointments.chat', $payment))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('appointment_messages', [
            'appointment_payment_id' => $payment->id,
            'sender_id' => $student->id,
            'body' => 'Yes, 10am works for me.',
        ]);

        $notification = $employer->notifications()
            ->where('type', AppointmentMessageReceivedNotification::class)
            ->first();

        $this->assertNotNull($notification);
        $this->assertNull($notification->read_at);
        $this->assertSame($payment->id, $notification->data['appointment_payment_id']);

        $this->actingAs($employer)
            ->post(route('notifications.read', $notification))
            ->assertRedirect(route('employer.appointments.chat', $payment));

        $this->actingAs($employer)
            ->get(route('employer.appointments.chat', $payment))
            ->assertOk()
            ->assertSee('Yes, 10am works for me.');
    }

    public function test_chat_is_blocked_until_the_candidate_has_a_scheduled_appointment(): void
    {
        [$employer, $vacancy, $profile, $payment, $student] = $this->scheduledAppointment(
            status: AppointmentPaymentStatus::Pending,
        );

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
            ->assertOk()
            ->assertDontSee(route('employer.appointments.chat', $payment));

        $this->actingAs($employer)
            ->get(route('employer.appointments.chat', $payment))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('student.appointments.chat', $payment))
            ->assertForbidden();

        $this->actingAs($employer)
            ->post(route('employer.appointments.messages.store', $payment), ['body' => 'Hello there'])
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('student.appointments.messages.store', $payment), ['body' => 'Hello there'])
            ->assertForbidden();

        $this->assertDatabaseCount('appointment_messages', 0);
    }

    public function test_chat_respects_ownership_and_validates_the_message_body(): void
    {
        [$employer, $vacancy, $profile, $payment, $student] = $this->scheduledAppointment();

        $otherEmployer = User::factory()->employer()->create();
        Company::factory()->create(['user_id' => $otherEmployer->id]);
        $otherStudent = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $otherStudent->id]);

        $this->get(route('employer.appointments.chat', $payment))->assertRedirect(route('login'));

        $this->actingAs($otherEmployer)
            ->get(route('employer.appointments.chat', $payment))
            ->assertNotFound();

        $this->actingAs($otherEmployer)
            ->post(route('employer.appointments.messages.store', $payment), ['body' => 'Hello there'])
            ->assertNotFound();

        $this->actingAs($otherStudent)
            ->get(route('student.appointments.chat', $payment))
            ->assertNotFound();

        $this->actingAs($otherStudent)
            ->post(route('student.appointments.messages.store', $payment), ['body' => 'Hello there'])
            ->assertNotFound();

        $this->actingAs($employer)
            ->from(route('employer.appointments.chat', $payment))
            ->post(route('employer.appointments.messages.store', $payment), ['body' => ''])
            ->assertRedirect(route('employer.appointments.chat', $payment))
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('appointment_messages', 0);
    }

    public function test_hired_and_refunded_scheduled_candidates_keep_chat_access(): void
    {
        foreach ([AppointmentPaymentStatus::Forfeited, AppointmentPaymentStatus::RefundedPartial] as $status) {
            [$employer, $vacancy, $profile, $payment, $student] = $this->scheduledAppointment(status: $status);

            $this->actingAs($employer)
                ->get(route('employer.appointments.chat', $payment))
                ->assertOk();

            $this->actingAs($student)
                ->get(route('student.appointments.chat', $payment))
                ->assertOk();
        }
    }

    public function test_student_dashboard_card_opens_scheduled_interviews_with_chat(): void
    {
        [$employer, $vacancy, $profile, $payment, $student] = $this->scheduledAppointment();

        $pendingVacancy = Vacancy::factory()->published()->create([
            'company_id' => $vacancy->company_id,
            'title' => 'Pending Interview Role',
        ]);
        $pendingRequest = MeetingRequest::factory()->create([
            'vacancy_id' => $pendingVacancy->id,
            'company_id' => $vacancy->company_id,
            'requested_by' => $employer->id,
        ]);

        $pendingPayment = AppointmentPayment::factory()->create([
            'meeting_request_id' => $pendingRequest->id,
            'vacancy_id' => $pendingVacancy->id,
            'company_id' => $vacancy->company_id,
            'student_profile_id' => $profile->id,
            'user_id' => $student->id,
            'status' => AppointmentPaymentStatus::Pending,
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertViewHas('scheduledAppointmentCount', 1)
            ->assertSee(route('student.appointments.scheduled'))
            ->assertSee('Scheduled interviews');

        $this->actingAs($student)
            ->get(route('student.appointments.scheduled'))
            ->assertOk()
            ->assertSee($vacancy->title)
            ->assertSee($vacancy->company->name)
            ->assertSee(route('student.appointments.chat', $payment))
            ->assertDontSee($pendingVacancy->title)
            ->assertDontSee(route('student.appointments.chat', $pendingPayment));

        $otherStudent = User::factory()->student()->create();
        StudentProfile::factory()->create(['user_id' => $otherStudent->id]);

        $this->actingAs($otherStudent)
            ->get(route('student.appointments.scheduled'))
            ->assertOk()
            ->assertSee('No scheduled interviews yet')
            ->assertDontSee($vacancy->title);
    }

    /**
     * @return array{User, Vacancy, StudentProfile, AppointmentPayment, User}
     */
    private function scheduledAppointment(
        AppointmentPaymentStatus $status = AppointmentPaymentStatus::Paid,
    ): array {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->create(['user_id' => $employer->id]);
        $vacancy = Vacancy::factory()->published()->create(['company_id' => $company->id]);

        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->create(['user_id' => $student->id]);

        $meetingRequest = MeetingRequest::factory()->create([
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
            'requested_by' => $employer->id,
        ]);

        JobMatch::query()->updateOrCreate(
            [
                'vacancy_id' => $vacancy->id,
                'student_profile_id' => $profile->id,
            ],
            [
                'score' => 80,
                'breakdown' => JobMatch::factory()->make()->breakdown,
                'calculated_at' => now(),
            ],
        );

        $student->notify(new MeetingAppointmentRequestedNotification($meetingRequest));
        $requestNotificationId = $student->notifications()
            ->where('type', MeetingAppointmentRequestedNotification::class)
            ->latest('created_at')
            ->value('id');

        $payment = AppointmentPayment::factory()->create([
            'meeting_request_id' => $meetingRequest->id,
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
            'student_profile_id' => $profile->id,
            'user_id' => $student->id,
            'notification_id' => $requestNotificationId,
            'status' => $status,
            'scheduled_for' => now()->addDays(3),
            'paid_at' => $status === AppointmentPaymentStatus::Pending ? null : now(),
        ]);

        return [$employer, $vacancy, $profile, $payment, $student];
    }
}
