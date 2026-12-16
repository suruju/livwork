<?php

namespace Tests\Feature;

use App\Enums\AppointmentPaymentStatus;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Notifications\AppointmentScheduledMailNotification;
use App\Notifications\AppointmentScheduledNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use App\Services\Payments\AppointmentDepositPricing;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class StudentAppointmentTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_student_can_view_pending_appointments(): void
    {
        [$student] = $this->appointmentForStudent();

        $this->actingAs($student)
            ->get(route('student.appointments.index'))
            ->assertOk()
            ->assertSee('Project Manager')
            ->assertSee('Acme Labs')
            ->assertSee('You have an appointment request for Project Manager at Acme Labs.')
            ->assertSee('Pending')
            ->assertSee('Schedule')
            ->assertDontSee('Mark as read');
    }

    public function test_student_can_open_the_schedule_page_and_see_the_deposit_terms(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->get(route('student.appointments.schedule', $notification->id))
            ->assertOk()
            ->assertSee('USD 100.00')
            ->assertSee('USD 65.00')
            ->assertSee('USD 35.00')
            ->assertSee('I agree to the appointment deposit terms')
            ->assertSee('PayPal')
            ->assertSee('Fonepay');
    }

    public function test_configured_deposit_amounts_are_used_on_the_schedule_page(): void
    {
        app(AppointmentDepositPricing::class)->update(12000, 8000);

        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->get(route('student.appointments.schedule', $notification->id))
            ->assertOk()
            ->assertSee('USD 120.00')
            ->assertSee('USD 80.00')
            ->assertSee('USD 40.00');
    }

    public function test_student_must_agree_to_the_terms_to_pay(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'paypal',
                'scheduled_for' => now()->addWeek()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('agreed');

        $this->assertDatabaseCount('appointment_payments', 0);
    }

    public function test_student_must_pick_a_future_appointment_time(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'paypal',
                'scheduled_for' => now()->subDay()->format('Y-m-d\TH:i'),
                'agreed' => '1',
            ])
            ->assertSessionHasErrors('scheduled_for');

        $this->assertDatabaseCount('appointment_payments', 0);
    }

    public function test_student_can_complete_demo_payment_and_is_scheduled(): void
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
        $this->assertSame('demo', $payment->gateway_mode);
        $this->assertTrue($payment->isPending());

        $this->actingAs($student)
            ->post(route('student.appointments.payments.demo.approve', $payment))
            ->assertRedirect(route('student.appointments.index'));

        $this->assertTrue($payment->fresh()->isPaid());
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($student)
            ->get(route('student.appointments.index'))
            ->assertOk()
            ->assertSee('Scheduled')
            ->assertDontSee('Mark as read');

        $this->actingAs($student)
            ->get(route('student.appointments.schedule', $notification->id))
            ->assertRedirect(route('student.appointments.index'));

        $this->assertDatabaseCount('appointment_payments', 1);
    }

    public function test_scheduling_a_meeting_notifies_the_employer_with_candidate_email_and_whatsapp_number(): void
    {
        [$student, $meetingRequest] = $this->appointmentForStudent();
        $meetingRequest->loadMissing('company.user');
        $employer = $meetingRequest->company->user;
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
        $payment->studentProfile->update(['phone' => '+977 980-1234567']);

        $this->actingAs($student)
            ->post(route('student.appointments.payments.demo.approve', $payment))
            ->assertRedirect(route('student.appointments.index'));

        $this->assertTrue($payment->fresh()->isPaid());

        Notification::assertSentTo($employer, AppointmentScheduledNotification::class,
            function (AppointmentScheduledNotification $n) use ($employer, $student): bool {
                $data = $n->toArray($employer);

                return $data['candidate_email'] === $student->email
                    && $data['candidate_phone'] === '+977 980-1234567'
                    && str_contains($data['message'], $student->email)
                    && str_contains($data['message'], '+977 980-1234567');
            });

        Notification::assertSentTo($employer, AppointmentScheduledMailNotification::class,
            function (AppointmentScheduledMailNotification $n) use ($employer, $student): bool {
                $mail = $n->toMail($employer);

                return $n->via($employer) === ['mail']
                    && collect($mail->introLines)->contains(fn (string $line): bool => str_contains($line, $student->email))
                    && collect($mail->introLines)->contains(fn (string $line): bool => str_contains($line, '+977 980-1234567'));
            });

        Notification::assertSentToTimes($employer, AppointmentScheduledNotification::class, 1);
        Notification::assertSentToTimes($employer, AppointmentScheduledMailNotification::class, 1);
        Notification::assertNotSentTo($student, AppointmentScheduledNotification::class);
        Notification::assertNotSentTo($student, AppointmentScheduledMailNotification::class);
    }

    public function test_scheduling_notification_notes_when_no_whatsapp_number_is_on_the_profile(): void
    {
        [$student, $meetingRequest] = $this->appointmentForStudent();
        $meetingRequest->loadMissing('company.user');
        $employer = $meetingRequest->company->user;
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
        $payment->studentProfile->update(['phone' => null]);

        $this->actingAs($student)
            ->post(route('student.appointments.payments.demo.approve', $payment))
            ->assertRedirect(route('student.appointments.index'));

        Notification::assertSentTo($employer, AppointmentScheduledNotification::class,
            function (AppointmentScheduledNotification $n) use ($employer, $student): bool {
                $data = $n->toArray($employer);

                return $data['candidate_email'] === $student->email
                    && $data['candidate_phone'] === null
                    && str_contains($data['message'], 'not provided');
            });

        Notification::assertSentTo($employer, AppointmentScheduledMailNotification::class,
            function (AppointmentScheduledMailNotification $n) use ($employer): bool {
                $mail = $n->toMail($employer);

                return collect($mail->introLines)->contains(fn (string $line): bool => str_contains($line, 'WhatsApp (mobile): not provided'));
            });
    }

    public function test_another_student_cannot_open_the_schedule_page(): void
    {
        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();
        $other = User::factory()->student()->create();

        $this->actingAs($other)
            ->get(route('student.appointments.schedule', $notification->id))
            ->assertNotFound();
    }

    public function test_paypal_sandbox_checkout_marks_the_payment_paid(): void
    {
        config([
            'livwork.appointment.gateways.paypal.client_id' => 'paypal-demo-client',
            'livwork.appointment.gateways.paypal.client_secret' => 'paypal-demo-secret',
            'livwork.appointment.gateways.paypal.base_url' => 'https://api-m.sandbox.paypal.com',
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'token-123'], 200),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-1',
                'links' => [
                    ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1'],
                ],
            ], 201),
            'https://api-m.sandbox.paypal.com/v2/checkout/orders/ORDER-1/capture' => Http::response([
                'id' => 'ORDER-1',
                'status' => 'COMPLETED',
                'purchase_units' => [[
                    'payments' => [
                        'captures' => [[
                            'amount' => ['currency_code' => 'USD', 'value' => '100.00'],
                        ]],
                    ],
                ]],
            ], 201),
        ]);

        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'paypal',
                'scheduled_for' => now()->addWeek()->format('Y-m-d\TH:i'),
                'agreed' => '1',
            ])
            ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1');

        $payment = AppointmentPayment::query()->firstOrFail();
        $this->assertSame('sandbox', $payment->gateway_mode);
        $this->assertSame('ORDER-1', $payment->gateway_reference);

        $this->actingAs($student)
            ->get(route('student.appointments.payments.return', [$payment, 'paypal']).'?token=ORDER-1')
            ->assertRedirect(route('student.appointments.index'));

        $payment->refresh();
        $this->assertSame(AppointmentPaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_fonepay_sandbox_checkout_marks_the_payment_paid(): void
    {
        config([
            'livwork.appointment.gateways.fonepay.merchant_id' => 'FBOKDEMO',
            'livwork.appointment.gateways.fonepay.secret_key' => 'fonepay-demo-secret',
            'livwork.appointment.gateways.fonepay.gateway_url' => 'https://fonepay.example/gateway',
            'livwork.appointment.gateways.fonepay.inquiry_url' => 'https://fonepay.example/inquiry',
        ]);

        Http::fake([
            'fonepay.example/inquiry' => Http::response([
                'status' => 'success',
                'amount' => '100.00',
                'currency' => 'USD',
            ]),
        ]);

        [$student] = $this->appointmentForStudent();
        $notification = $student->notifications()->firstOrFail();

        $response = $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'fonepay',
                'scheduled_for' => now()->addWeek()->format('Y-m-d\TH:i'),
                'agreed' => '1',
            ]);

        $payment = AppointmentPayment::query()->firstOrFail();
        $this->assertSame('sandbox', $payment->gateway_mode);
        $this->assertNotNull($payment->prn);

        $response->assertRedirect();
        $this->assertStringContainsString('PRN='.$payment->prn, $response->headers->get('Location'));

        $this->actingAs($student)
            ->get(route('student.appointments.payments.return', [$payment, 'fonepay']).'?'.http_build_query([
                'PRN' => $payment->prn,
                'payment_status' => 'true',
            ]))
            ->assertRedirect(route('student.appointments.index'));

        $this->assertTrue($payment->fresh()->isPaid());
    }

    public function test_student_sees_an_empty_state_without_appointments(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('student.appointments.index'))
            ->assertOk()
            ->assertSee('No appointment requests yet');
    }

    public function test_non_students_cannot_view_pending_appointments(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('student.appointments.index'))
            ->assertForbidden();
    }

    /**
     * @return array{User, MeetingRequest}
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

        return [$student, $meetingRequest];
    }
}
