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
use App\Notifications\AppointmentRescheduledNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmployerRescheduleTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_employer_can_reschedule_to_a_later_time_and_admin_and_job_seeker_are_notified(): void
    {
        Notification::fake();

        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$employer, $vacancy, $profile, $payment, $student, $admin] = $this->makeScheduledAppointment(
            scheduledFor: $base->copy()->addDays(2),
            reminderTwoDaysAt: $base->copy()->subDay(),
        );

        $newTime = $base->copy()->addDays(4)->setTime(14, 30);

        $this->actingAs($employer)
            ->from(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
            ->patch(route('employer.vacancies.candidates.reschedule', [$vacancy, $profile]), [
                'scheduled_for' => $newTime->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
            ->assertSessionHas('status');

        $payment->refresh();
        $this->assertTrue($payment->scheduled_for->equalTo($newTime));
        $this->assertNull($payment->reminder_two_days_at);

        Notification::assertSentTo($student, AppointmentRescheduledNotification::class,
            fn (AppointmentRescheduledNotification $n): bool => $n->previousScheduledFor->equalTo($base->copy()->addDays(2))
                && in_array('mail', $n->via($student), true)
                && in_array('database', $n->via($student), true));
        Notification::assertSentTo($admin, AppointmentRescheduledNotification::class);
        Notification::assertNotSentTo($employer, AppointmentRescheduledNotification::class);
    }

    public function test_reschedule_rejects_times_not_after_the_current_appointment(): void
    {
        Notification::fake();

        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$employer, $vacancy, $profile, $payment] = $this->makeScheduledAppointment(
            scheduledFor: $base->copy()->addDays(2),
        );

        foreach ([$base->copy()->addDays(2), $base->copy()->addDay()] as $invalid) {
            $this->actingAs($employer)
                ->from(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
                ->patch(route('employer.vacancies.candidates.reschedule', [$vacancy, $profile]), [
                    'scheduled_for' => $invalid->format('Y-m-d\TH:i'),
                ])
                ->assertSessionHasErrors('scheduled_for');
        }

        $this->assertTrue($payment->fresh()->scheduled_for->equalTo($base->copy()->addDays(2)));
        Notification::assertNothingSent();
    }

    public function test_reschedule_rejects_past_times_even_when_after_an_elapsed_appointment(): void
    {
        Notification::fake();

        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$employer, $vacancy, $profile, $payment] = $this->makeScheduledAppointment(
            scheduledFor: $base->copy()->subDays(2),
        );

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.reschedule', [$vacancy, $profile]), [
                'scheduled_for' => $base->copy()->subDay()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('scheduled_for');
    }

    public function test_foreign_employer_cannot_reschedule(): void
    {
        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$employer, $vacancy, $profile] = $this->makeScheduledAppointment(
            scheduledFor: $base->copy()->addDays(2),
        );

        $otherEmployer = User::factory()->employer()->create();

        $this->actingAs($otherEmployer)
            ->patch(route('employer.vacancies.candidates.reschedule', [$vacancy, $profile]), [
                'scheduled_for' => $base->copy()->addDays(3)->format('Y-m-d\TH:i'),
            ])
            ->assertNotFound();
    }

    public function test_hired_appointment_can_be_rescheduled_and_shows_the_button(): void
    {
        Notification::fake();

        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$employer, $vacancy, $profile, $payment, $student] = $this->makeScheduledAppointment(
            scheduledFor: $base->copy()->addDays(2),
            interviewStatus: 'hired',
            status: AppointmentPaymentStatus::Forfeited,
        );

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
            ->assertOk()
            ->assertSee(__('Reschedule'));

        $newTime = $base->copy()->addDays(3);

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.reschedule', [$vacancy, $profile]), [
                'scheduled_for' => $newTime->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        $this->assertTrue($payment->fresh()->scheduled_for->equalTo($newTime));
        Notification::assertSentTo($student, AppointmentRescheduledNotification::class);
    }

    public function test_reschedule_notice_appears_on_the_job_seeker_appointments_page(): void
    {
        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$employer, $vacancy, $profile, $payment, $student] = $this->makeScheduledAppointment(
            scheduledFor: $base->copy()->addDays(2),
        );

        $this->actingAs($employer)
            ->patch(route('employer.vacancies.candidates.reschedule', [$vacancy, $profile]), [
                'scheduled_for' => $base->copy()->addDays(4)->format('Y-m-d\TH:i'),
            ]);

        $this->actingAs($student)
            ->get(route('student.appointments.index'))
            ->assertOk()
            ->assertSee('rescheduled your appointment');
    }

    public function test_scheduled_tab_shows_the_reschedule_form(): void
    {
        $base = Carbon::parse('2026-12-20 09:00:00');
        Carbon::setTestNow($base);

        [$employer, $vacancy, $profile] = $this->makeScheduledAppointment(
            scheduledFor: $base->copy()->addDays(2),
        );

        // Make the candidate discoverable in the Scheduled tab.
        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']))
            ->assertOk()
            ->assertSee(__('Reschedule'));
    }

    /**
     * @return array{User, Vacancy, StudentProfile, AppointmentPayment, User, User}
     */
    private function makeScheduledAppointment(
        Carbon $scheduledFor,
        string $interviewStatus = 'pending',
        ?Carbon $reminderTwoDaysAt = null,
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

        $admin = User::factory()->admin()->create();

        // The profile observer may already have created this match; upsert the score.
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

        $payment = AppointmentPayment::factory()->paid()->create([
            'meeting_request_id' => $meetingRequest->id,
            'vacancy_id' => $vacancy->id,
            'company_id' => $company->id,
            'student_profile_id' => $profile->id,
            'user_id' => $student->id,
            'status' => $status,
            'interview_status' => $interviewStatus,
            'scheduled_for' => $scheduledFor,
            'reminder_two_days_at' => $reminderTwoDaysAt,
        ]);

        return [$employer, $vacancy, $profile, $payment, $student, $admin];
    }
}
