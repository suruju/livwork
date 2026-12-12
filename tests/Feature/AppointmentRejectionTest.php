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
use App\Notifications\AppointmentRejectedNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AppointmentRejectionTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_pending_appointment_offers_reject_action(): void
    {
        [$student, $meetingRequest] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->get(route('student.appointments.index'))
            ->assertOk()
            ->assertSee('Reject')
            ->assertSee('Reject this appointment?')
            ->assertSee(route('student.appointments.reject', $notification->id), false)
            ->assertDontSee('Rejected');
    }

    public function test_student_can_reject_appointment_with_reason_and_employer_and_admin_are_notified(): void
    {
        [$student, $meetingRequest, $employer, $admin] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        Notification::fake();

        $this->actingAs($student)
            ->patch(route('student.appointments.reject', $notification->id), [
                'reason' => 'The schedule no longer works for me.',
            ])
            ->assertRedirect(route('student.appointments.index'))
            ->assertSessionHas('status', 'Appointment rejected. The employer and admin have been notified.');

        $fresh = $notification->fresh();
        $this->assertNotEmpty($fresh->data['rejected_at'] ?? null);
        $this->assertSame('The schedule no longer works for me.', $fresh->data['rejection_reason'] ?? null);
        $this->assertNotNull($fresh->read_at);

        Notification::assertSentTo($employer, AppointmentRejectedNotification::class,
            fn (AppointmentRejectedNotification $n): bool => $n->candidate->is($student)
                && $n->reason === 'The schedule no longer works for me.'
                && in_array('mail', $n->via($employer), true)
                && in_array('database', $n->via($employer), true));
        Notification::assertSentTo($admin, AppointmentRejectedNotification::class);
        Notification::assertNotSentTo($student, AppointmentRejectedNotification::class);
    }

    public function test_student_can_reject_appointment_without_reason(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        Notification::fake();

        $this->actingAs($student)
            ->patch(route('student.appointments.reject', $notification->id), [])
            ->assertRedirect(route('student.appointments.index'));

        $fresh = $notification->fresh();
        $this->assertNotEmpty($fresh->data['rejected_at'] ?? null);
        $this->assertNull($fresh->data['rejection_reason'] ?? null);
    }

    public function test_rejection_reason_is_validated(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->from(route('student.appointments.index'))
            ->patch(route('student.appointments.reject', $notification->id), [
                'reason' => str_repeat('a', 501),
            ])
            ->assertRedirect(route('student.appointments.index'))
            ->assertSessionHasErrors('reason');

        $this->assertEmpty($notification->fresh()->data['rejected_at'] ?? null);
    }

    public function test_rejected_appointment_shows_rejected_state_and_cannot_be_scheduled(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        Notification::fake();

        $this->actingAs($student)
            ->patch(route('student.appointments.reject', $notification->id), [
                'reason' => 'Found another role.',
            ])
            ->assertRedirect(route('student.appointments.index'));

        $this->actingAs($student)
            ->get(route('student.appointments.index'))
            ->assertOk()
            ->assertSee('Rejected')
            ->assertSee('Found another role.')
            ->assertDontSee('Reject this appointment?')
            ->assertDontSee('Confirm rejection')
            ->assertDontSee(route('student.appointments.schedule', $notification->id), false);

        $this->actingAs($student)
            ->get(route('student.appointments.schedule', $notification->id))
            ->assertRedirect(route('student.appointments.index'))
            ->assertSessionHas('status', 'You have rejected this appointment.');

        $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'paypal',
                'scheduled_for' => now()->addWeek()->format('Y-m-d\TH:i'),
                'agreed' => '1',
            ])
            ->assertRedirect(route('student.appointments.index'));

        $this->assertDatabaseCount('appointment_payments', 0);
    }

    public function test_rejecting_twice_notifies_only_once(): void
    {
        [$student, $meetingRequest, $employer] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        Notification::fake();

        $this->actingAs($student)
            ->patch(route('student.appointments.reject', $notification->id), [])
            ->assertRedirect(route('student.appointments.index'));

        $this->actingAs($student)
            ->patch(route('student.appointments.reject', $notification->id), [])
            ->assertRedirect(route('student.appointments.index'))
            ->assertSessionHas('status', 'You have already rejected this appointment.');

        Notification::assertSentToTimes($employer, AppointmentRejectedNotification::class, 1);
    }

    public function test_paid_appointment_cannot_be_rejected(): void
    {
        [$student] = $this->appointmentForStudent();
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

        Notification::fake();

        $this->actingAs($student)
            ->patch(route('student.appointments.reject', $notification->id), [])
            ->assertRedirect(route('student.appointments.index'))
            ->assertSessionHas('status', 'This appointment is already scheduled.');

        $this->assertTrue($payment->fresh()->isPaid());
        $this->assertEmpty($notification->fresh()->data['rejected_at'] ?? null);
    }

    public function test_pending_payment_is_cancelled_and_cannot_complete_after_rejection(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'paypal',
                'scheduled_for' => now()->addWeek()->format('Y-m-d\TH:i'),
                'agreed' => '1',
            ])
            ->assertRedirect();

        $payment = AppointmentPayment::query()->firstOrFail();
        $this->assertTrue($payment->isPending());

        Notification::fake();

        $this->actingAs($student)
            ->patch(route('student.appointments.reject', $notification->id), [])
            ->assertRedirect(route('student.appointments.index'));

        $this->assertSame(AppointmentPaymentStatus::Cancelled, $payment->fresh()->status);

        $this->actingAs($student)
            ->post(route('student.appointments.payments.demo.approve', $payment))
            ->assertRedirect(route('student.appointments.index'));

        $this->assertSame(AppointmentPaymentStatus::Cancelled, $payment->fresh()->status);
    }

    public function test_another_student_cannot_reject_the_appointment(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();
        $other = User::factory()->student()->create();

        $this->actingAs($other)
            ->patch(route('student.appointments.reject', $notification->id), [])
            ->assertNotFound();

        $this->assertEmpty($notification->fresh()->data['rejected_at'] ?? null);
    }

    public function test_admin_appointment_page_shows_rejected_candidate(): void
    {
        [$student, $meetingRequest] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();
        $admin = User::factory()->admin()->create();

        JobMatch::factory()->create([
            'student_profile_id' => $student->studentProfile->id,
            'vacancy_id' => $meetingRequest->vacancy_id,
            'shortlisted_at' => now(),
        ]);

        Notification::fake();

        $this->actingAs($student)
            ->patch(route('student.appointments.reject', $notification->id), [])
            ->assertRedirect(route('student.appointments.index'));

        $this->actingAs($admin)
            ->get(route('admin.meeting-requests.show', $meetingRequest))
            ->assertOk()
            ->assertSee('Rejected');
    }

    /**
     * @return array{User, MeetingRequest, User, User}
     */
    private function appointmentForStudent(): array
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create(['name' => 'Acme Labs']);
        $vacancy = Vacancy::factory()->for($company)->published()->create(['title' => 'Project Manager']);
        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);

        $student = User::factory()->student()->create();
        StudentProfile::factory()->for($student)->create();
        $student->notify(new MeetingAppointmentRequestedNotification($meetingRequest));

        $admin = User::factory()->admin()->create();

        return [$student, $meetingRequest, $employer, $admin];
    }
}
