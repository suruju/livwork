<?php

namespace Tests\Feature;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\VacancyUnlockStatus;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\JobMatch;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use App\Notifications\AppointmentScheduledNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PaymentSecurityTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_demo_approval_cannot_self_approve_a_sandbox_payment(): void
    {
        [$student, $employer, $company, $vacancy, $meetingRequest] = $this->appointmentWorld();

        $payment = AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($student->studentProfile, 'studentProfile')
            ->for($student, 'user')
            ->create([
                'gateway' => 'paypal',
                'gateway_mode' => 'sandbox',
                'notification_id' => $student->notifications()->firstOrFail()->id,
            ]);

        $this->actingAs($student)
            ->post(route('student.appointments.payments.demo.approve', $payment))
            ->assertForbidden();

        $this->assertTrue($payment->fresh()->isPending());
    }

    public function test_demo_approval_is_blocked_when_demo_payments_are_disabled(): void
    {
        config(['livwork.appointment.allow_demo_payments' => false]);

        [$student, $employer, $company, $vacancy, $meetingRequest] = $this->appointmentWorld();

        $payment = AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($student->studentProfile, 'studentProfile')
            ->for($student, 'user')
            ->create([
                'gateway' => 'paypal',
                'gateway_mode' => 'demo',
                'notification_id' => $student->notifications()->firstOrFail()->id,
            ]);

        $this->actingAs($student)
            ->post(route('student.appointments.payments.demo.approve', $payment))
            ->assertForbidden();

        $this->assertTrue($payment->fresh()->isPending());
    }

    public function test_fonepay_return_without_inquiry_url_is_never_trusted(): void
    {
        config([
            'livwork.appointment.gateways.fonepay.merchant_id' => 'FBOKDEMO',
            'livwork.appointment.gateways.fonepay.secret_key' => 'fonepay-secret',
            'livwork.appointment.gateways.fonepay.gateway_url' => 'https://fonepay.example/gateway',
            'livwork.appointment.gateways.fonepay.inquiry_url' => null,
        ]);

        [$student] = $this->appointmentWorld();
        $notification = $student->notifications()->firstOrFail();

        $this->actingAs($student)
            ->post(route('student.appointments.pay', $notification->id), [
                'gateway' => 'fonepay',
                'scheduled_for' => now()->addWeek()->format('Y-m-d\TH:i'),
                'agreed' => '1',
            ]);

        $payment = AppointmentPayment::query()->firstOrFail();

        $this->actingAs($student)
            ->get(route('student.appointments.payments.return', [$payment, 'fonepay']).'?'.http_build_query([
                'PRN' => $payment->prn,
                'payment_status' => 'true',
            ]))
            ->assertSessionHasErrors('gateway');

        $this->assertTrue($payment->fresh()->isPending());
    }

    public function test_paypal_webhook_completes_payment_once_and_is_idempotent(): void
    {
        config([
            'livwork.appointment.gateways.paypal.client_id' => 'client-id',
            'livwork.appointment.gateways.paypal.client_secret' => 'client-secret',
            'livwork.appointment.gateways.paypal.webhook_id' => 'webhook-1',
        ]);

        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'token-1']),
            'api-m.sandbox.paypal.com/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
        ]);

        [$student, $employer, $company, $vacancy, $meetingRequest] = $this->appointmentWorld();

        $payment = AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($student->studentProfile, 'studentProfile')
            ->for($student, 'user')
            ->create([
                'gateway' => 'paypal',
                'gateway_mode' => 'sandbox',
                'gateway_reference' => 'ORDER-9',
                'notification_id' => $student->notifications()->firstOrFail()->id,
            ]);

        $payload = [
            'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
            'resource' => [
                'id' => 'CAPTURE-9',
                'amount' => ['value' => '100.00', 'currency_code' => 'USD'],
                'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-9']],
            ],
        ];
        $headers = [
            'paypal-transmission-id' => 'tx-1',
            'paypal-transmission-time' => now()->toIso8601String(),
            'paypal-cert-url' => 'https://api-m.sandbox.paypal.com/cert',
            'paypal-auth-algo' => 'SHA256withRSA',
            'paypal-transmission-sig' => 'sig-1',
        ];

        $this->postJson(route('payments.webhooks.paypal'), $payload, $headers)->assertOk();

        $payment->refresh();
        $this->assertTrue($payment->isPaid());
        $paidAt = $payment->paid_at;

        $this->travel(1)->minutes();

        $this->postJson(route('payments.webhooks.paypal'), $payload, $headers)->assertOk();

        $payment->refresh();
        $this->assertEquals($paidAt, $payment->paid_at);
        $this->assertSame(1, $employer->notifications()->where('type', AppointmentScheduledNotification::class)->count());
    }

    public function test_paypal_unlock_checkout_starts_pending_and_capture_marks_paid(): void
    {
        config([
            'livwork.appointment.gateways.paypal.client_id' => 'client-id',
            'livwork.appointment.gateways.paypal.client_secret' => 'client-secret',
        ]);

        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'token-1']),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
                'id' => 'ORDER-U1',
                'links' => [['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-U1']],
            ], 201),
            'api-m.sandbox.paypal.com/v2/checkout/orders/ORDER-U1/capture' => Http::response([
                'id' => 'ORDER-U1',
                'status' => 'COMPLETED',
                'purchase_units' => [[
                    'payments' => [
                        'captures' => [[
                            'id' => 'CAPTURE-U1',
                            'amount' => ['currency_code' => 'GBP', 'value' => '29.00'],
                        ]],
                    ],
                ]],
            ], 201),
        ]);

        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->published()->create();
        $candidate = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($candidate)->create();
        JobMatch::factory()->for($vacancy)->for($profile, 'studentProfile')->create(['score' => 88]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.unlock', $vacancy))
            ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-U1');

        $unlock = VacancyUnlock::query()->firstOrFail();
        $this->assertSame(VacancyUnlockStatus::Pending, $unlock->status);
        $this->assertSame('ORDER-U1', $unlock->gateway_reference);

        $this->actingAs($employer)
            ->get(route('employer.vacancies.candidates.unlock.return', [$vacancy, 'paypal']).'?token=ORDER-U1')
            ->assertRedirect(route('employer.vacancies.candidates.index', $vacancy));

        $unlock->refresh();
        $this->assertSame(VacancyUnlockStatus::Paid, $unlock->status);
        $this->assertSame('CAPTURE-U1', $unlock->capture_reference);
        $this->assertNotNull($unlock->paid_at);
    }

    public function test_fonepay_refund_fails_closed_without_external_confirmation(): void
    {
        [$student, $employer, $company, $vacancy, $meetingRequest] = $this->appointmentWorld();

        $payment = AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($student->studentProfile, 'studentProfile')
            ->for($student, 'user')
            ->paid()
            ->create([
                'gateway' => 'fonepay',
                'gateway_mode' => 'live',
                'interview_status' => 'denied',
            ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.refunds.refund', $payment))
            ->assertSessionHasErrors('gateway');

        $payment->refresh();
        $this->assertSame(AppointmentPaymentStatus::Paid, $payment->status);
        $this->assertNull($payment->refunded_at);

        $this->actingAs($admin)
            ->patch(route('admin.refunds.refund', $payment), ['external_confirmation' => '1'])
            ->assertSessionHas('status');

        $payment->refresh();
        $this->assertSame(AppointmentPaymentStatus::RefundedPartial, $payment->status);
        $this->assertStringStartsWith('FONEPAY-MANUAL-', $payment->refund_reference);
        $this->assertSame($admin->id, $payment->refunded_by);
    }

    /**
     * @return array{User, User, Company, Vacancy, MeetingRequest}
     */
    private function appointmentWorld(): array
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

        return [$student, $employer, $company, $vacancy, $meetingRequest];
    }
}
