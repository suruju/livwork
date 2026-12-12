<?php

namespace Tests\Feature;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\AppointmentReminderStage;
use App\Enums\MeetingRequestStatus;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\AppointmentReminderNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AppointmentReminderTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_reminders_fire_at_two_days_one_day_and_two_hours_for_all_parties(): void
    {
        Notification::fake();

        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$payment, $student, $employer, $admin] = $this->makePaidAppointment(
            scheduledFor: $base->copy()->addDays(3),
        );

        // Too early: nothing due yet.
        $this->runReminderCommand();
        Notification::assertNothingSentTo($student);
        $this->assertNull($payment->fresh()->reminder_two_days_at);

        // Two days before.
        Carbon::setTestNow($base->copy()->addDay());
        $this->runReminderCommand();

        Notification::assertSentTo($student, AppointmentReminderNotification::class,
            fn (AppointmentReminderNotification $n): bool => $n->stage === AppointmentReminderStage::TwoDays);
        Notification::assertSentTo($employer, AppointmentReminderNotification::class,
            fn (AppointmentReminderNotification $n): bool => $n->stage === AppointmentReminderStage::TwoDays);
        Notification::assertSentTo($admin, AppointmentReminderNotification::class,
            fn (AppointmentReminderNotification $n): bool => $n->stage === AppointmentReminderStage::TwoDays);
        $this->assertNotNull($payment->fresh()->reminder_two_days_at);
        $this->assertNull($payment->fresh()->reminder_one_day_at);

        // Running again at the same time sends nothing extra.
        $this->runReminderCommand();
        Notification::assertSentToTimes($student, AppointmentReminderNotification::class, 1);

        // One day before.
        Carbon::setTestNow($base->copy()->addDays(2));
        $this->runReminderCommand();
        Notification::assertSentTo($student, AppointmentReminderNotification::class,
            fn (AppointmentReminderNotification $n): bool => $n->stage === AppointmentReminderStage::OneDay);
        Notification::assertSentToTimes($student, AppointmentReminderNotification::class, 2);

        // Two hours before.
        Carbon::setTestNow($base->copy()->addDays(3)->subHours(2));
        $this->runReminderCommand();
        Notification::assertSentTo($student, AppointmentReminderNotification::class,
            fn (AppointmentReminderNotification $n): bool => $n->stage === AppointmentReminderStage::TwoHours);
        Notification::assertSentToTimes($student, AppointmentReminderNotification::class, 3);
        Notification::assertSentToTimes($employer, AppointmentReminderNotification::class, 3);
        Notification::assertSentToTimes($admin, AppointmentReminderNotification::class, 3);
        $this->assertNotNull($payment->fresh()->reminder_two_hours_at);
    }

    public function test_late_booking_sends_only_the_most_imminent_due_reminder(): void
    {
        Notification::fake();

        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$payment, $student] = $this->makePaidAppointment(
            scheduledFor: $base->copy()->addHours(12),
        );

        $this->runReminderCommand();

        Notification::assertSentToTimes($student, AppointmentReminderNotification::class, 1);
        Notification::assertSentTo($student, AppointmentReminderNotification::class,
            fn (AppointmentReminderNotification $n): bool => $n->stage === AppointmentReminderStage::OneDay);

        $payment->refresh();
        $this->assertNotNull($payment->reminder_two_days_at);
        $this->assertNotNull($payment->reminder_one_day_at);
        $this->assertNull($payment->reminder_two_hours_at);
    }

    public function test_no_reminders_for_unpaid_past_or_decided_appointments(): void
    {
        Notification::fake();

        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$unpaid, $unpaidStudent] = $this->makePaidAppointment(
            scheduledFor: $base->copy()->addDay(),
            status: AppointmentPaymentStatus::Pending,
        );
        [$past, $pastStudent] = $this->makePaidAppointment(
            scheduledFor: $base->copy()->subHour(),
        );
        [$hired, $hiredStudent] = $this->makePaidAppointment(
            scheduledFor: $base->copy()->addDay(),
            interviewStatus: 'hired',
        );

        $this->runReminderCommand();

        Notification::assertNothingSentTo($unpaidStudent);
        Notification::assertNothingSentTo($pastStudent);
        Notification::assertNothingSentTo($hiredStudent);
    }

    public function test_reminder_notification_content_is_tailored_to_each_recipient(): void
    {
        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$payment, $student, $employer] = $this->makePaidAppointment(
            scheduledFor: $base->copy()->addDays(3),
        );

        $notification = new AppointmentReminderNotification($payment, AppointmentReminderStage::TwoDays);

        $studentData = $notification->toArray($student);
        $this->assertStringContainsString($payment->vacancy->title, $studentData['message']);
        $this->assertStringContainsString('your appointment', $studentData['message']);
        $this->assertSame(AppointmentReminderStage::TwoDays->value, $studentData['stage']);
        $this->assertSame($payment->id, $studentData['appointment_payment_id']);

        $employerData = $notification->toArray($employer);
        $this->assertStringContainsString('your meeting with', $employerData['message']);
    }

    public function test_reminders_appear_on_the_job_seeker_appointments_page(): void
    {
        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$payment, $student] = $this->makePaidAppointment(
            scheduledFor: $base->copy()->addDays(3),
        );

        // Persist a real database notification through the command.
        Carbon::setTestNow($base->copy()->addDay());
        $this->runReminderCommand();

        $this->actingAs($student)
            ->get(route('student.appointments.index'))
            ->assertOk()
            ->assertSee(__('Appointment reminders'))
            ->assertSee('your appointment for');
    }

    public function test_employer_dashboard_shows_schedule_requested_then_meeting_scheduled(): void
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->create(['user_id' => $employer->id]);
        $vacancy = Vacancy::factory()->create(['company_id' => $company->id]);

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertOk()
            ->assertSee($vacancy->title)
            ->assertDontSee(__('Schedule requested'))
            ->assertDontSee(__('Meeting scheduled'));

        MeetingRequest::factory()->create([
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
            'requested_by' => $employer->id,
            'status' => MeetingRequestStatus::Pending,
        ]);

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertSee(__('Schedule requested'))
            ->assertDontSee(__('Meeting scheduled'));

        AppointmentPayment::factory()->paid()->create([
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertSee(__('Meeting scheduled'))
            ->assertDontSee(__('Schedule requested'));
    }

    public function test_employer_dashboard_hides_schedule_requested_for_declined_requests(): void
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->create(['user_id' => $employer->id]);
        $vacancy = Vacancy::factory()->create(['company_id' => $company->id]);

        MeetingRequest::factory()->declined()->create([
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
            'requested_by' => $employer->id,
        ]);

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertDontSee(__('Schedule requested'))
            ->assertDontSee(__('Meeting scheduled'));
    }

    private function runReminderCommand(): void
    {
        $this->assertSame(0, Artisan::call('appointments:send-reminders'));
    }

    /**
     * @return array{AppointmentPayment, User, User, User}
     */
    private function makePaidAppointment(
        Carbon $scheduledFor,
        AppointmentPaymentStatus $status = AppointmentPaymentStatus::Paid,
        string $interviewStatus = 'pending',
    ): array {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->create(['user_id' => $employer->id]);
        $vacancy = Vacancy::factory()->create(['company_id' => $company->id]);

        $student = User::factory()->student()->create();
        $studentProfile = StudentProfile::factory()->create(['user_id' => $student->id]);

        $meetingRequest = MeetingRequest::factory()->create([
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
            'requested_by' => $employer->id,
            'status' => MeetingRequestStatus::Scheduled,
        ]);

        $admin = User::factory()->admin()->create();

        $payment = AppointmentPayment::factory()->create([
            'meeting_request_id' => $meetingRequest->id,
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
            'student_profile_id' => $studentProfile->id,
            'user_id' => $student->id,
            'status' => $status,
            'interview_status' => $interviewStatus,
            'scheduled_for' => $scheduledFor,
            'paid_at' => $status === AppointmentPaymentStatus::Paid ? now() : null,
        ]);

        return [$payment, $student, $employer, $admin];
    }
}
