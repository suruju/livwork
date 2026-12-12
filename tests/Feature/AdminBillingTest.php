<?php

namespace Tests\Feature;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\UserRole;
use App\Enums\VacancyUnlockStatus;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminBillingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_view_the_billing_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get(route('admin.billing.index'))
            ->assertOk()
            ->assertSee('Billing & collected funds')
            ->assertSee('Collected funds by month')
            ->assertSee('Vacancy payments');
    }

    public function test_non_admin_cannot_view_the_billing_page(): void
    {
        $employer = User::factory()->employer()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($employer)
            ->get(route('admin.billing.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.billing.index'))
            ->assertForbidden();
    }

    public function test_only_paid_unlocks_are_included_in_totals_and_table(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $company = Company::factory()->create(['name' => 'Paid Company']);

        $paidVacancy = Vacancy::factory()->for($company)->create(['title' => 'Paid Vacancy Role']);
        $this->paidUnlockFor($company, $paidVacancy, amount: 5000);

        $pendingVacancy = Vacancy::factory()->for($company)->create(['title' => 'Pending Vacancy Role']);
        VacancyUnlock::factory()
            ->for($pendingVacancy, 'vacancy')
            ->for($company, 'company')
            ->create([
                'status' => VacancyUnlockStatus::Pending,
                'amount' => 9000,
                'currency' => 'GBP',
            ]);

        $response = $this->actingAs($admin)->get(route('admin.billing.index'));

        $response->assertOk()
            ->assertSee('Paid Vacancy Role')
            ->assertDontSee('Pending Vacancy Role')
            ->assertViewHas('paidCount', 1)
            ->assertViewHas('mainCurrencyTotalLabel', '£50.00');
    }

    public function test_currency_totals_are_grouped_by_currency(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->paidUnlock(amount: 2900, currency: 'GBP');
        $this->paidUnlock(amount: 1000, currency: 'GBP');
        $this->paidUnlock(amount: 4550, currency: 'EUR');

        $response = $this->actingAs($admin)->get(route('admin.billing.index'));

        $response->assertOk();

        $totals = collect($response->viewData('currencyTotals'))->keyBy('currency');

        $this->assertSame(3900, $totals['GBP']['total_minor']);
        $this->assertSame(2, $totals['GBP']['payments_count']);
        $this->assertSame('£39.00', $totals['GBP']['total_label']);

        $this->assertSame(4550, $totals['EUR']['total_minor']);
        $this->assertSame(1, $totals['EUR']['payments_count']);
        $this->assertSame('€45.50', $totals['EUR']['total_label']);

        $response->assertViewHas('mainCurrencyTotalLabel', '£39.00');
    }

    public function test_monthly_chart_zero_fills_the_last_twelve_months(): void
    {
        Carbon::setTestNow('2026-03-15 10:00:00');

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->paidUnlock(amount: 1000, currency: 'GBP', paidAt: Carbon::parse('2026-01-10 09:00:00'));
        $this->paidUnlock(amount: 500, currency: 'GBP', paidAt: Carbon::parse('2026-03-02 09:00:00'));
        $this->paidUnlock(amount: 500, currency: 'GBP', paidAt: Carbon::parse('2026-03-20 09:00:00'));
        $this->paidUnlock(amount: 9999, currency: 'EUR', paidAt: Carbon::parse('2026-03-05 09:00:00'));

        $response = $this->actingAs($admin)->get(route('admin.billing.index'));

        $response->assertOk();

        $months = $response->viewData('chartMonths');
        $values = $response->viewData('chartValues');

        $this->assertCount(12, $months);
        $this->assertCount(12, $values);
        $this->assertSame('Apr', $months[0]);
        $this->assertSame('Mar', $months[11]);
        $this->assertSame(10.0, $values[9]);
        $this->assertSame(0.0, $values[10]);
        $this->assertSame(10.0, $values[11]);
    }

    public function test_billing_search_filters_by_company_and_vacancy_title(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $alpha = Company::factory()->create(['name' => 'Alpha Labs']);
        $alphaVacancy = Vacancy::factory()->for($alpha)->create(['title' => 'Data Analyst']);
        $this->paidUnlockFor($alpha, $alphaVacancy, reference: 'mock_alpha');

        $beta = Company::factory()->create(['name' => 'Beta Works']);
        $betaVacancy = Vacancy::factory()->for($beta)->create(['title' => 'Chef']);
        $this->paidUnlockFor($beta, $betaVacancy, reference: 'mock_beta');

        $this->actingAs($admin)
            ->get(route('admin.billing.index', ['search' => 'Alpha']))
            ->assertOk()
            ->assertSee('Data Analyst')
            ->assertDontSee('Chef');

        $this->actingAs($admin)
            ->get(route('admin.billing.index', ['search' => 'Chef']))
            ->assertOk()
            ->assertSee('Beta Works')
            ->assertDontSee('Data Analyst');
    }

    public function test_billing_currency_filter_narrows_the_payments_table(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $pound = Company::factory()->create(['name' => 'Pound Company']);
        $poundVacancy = Vacancy::factory()->for($pound)->create(['title' => 'Pound Role']);
        $this->paidUnlockFor($pound, $poundVacancy, amount: 2900, currency: 'GBP');

        $euro = Company::factory()->create(['name' => 'Euro Company']);
        $euroVacancy = Vacancy::factory()->for($euro)->create(['title' => 'Euro Role']);
        $this->paidUnlockFor($euro, $euroVacancy, amount: 4550, currency: 'EUR');

        $this->actingAs($admin)
            ->get(route('admin.billing.index', ['currency' => 'EUR']))
            ->assertOk()
            ->assertSee('Euro Role')
            ->assertDontSee('Pound Role')
            ->assertViewHas('currency', 'EUR');
    }

    public function test_payments_are_ordered_by_paid_date_descending(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $older = $this->paidUnlock(amount: 1000, currency: 'GBP', paidAt: Carbon::parse('2026-01-05 09:00:00'));
        $newer = $this->paidUnlock(amount: 2000, currency: 'GBP', paidAt: Carbon::parse('2026-02-10 09:00:00'));

        $response = $this->actingAs($admin)->get(route('admin.billing.index'));

        $response->assertOk();

        $this->assertSame(
            [$newer->id, $older->id],
            $response->viewData('payments')->pluck('id')->all(),
        );
    }

    public function test_admin_can_void_a_paid_payment_and_revoke_access(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $company = Company::factory()->create();
        $vacancy = Vacancy::factory()->for($company)->published()->create(['title' => 'Voided Role']);
        $unlock = $this->paidUnlockFor($company, $vacancy, amount: 5000);

        $this->actingAs($admin)
            ->from(route('admin.billing.index'))
            ->patch(route('admin.billing.void', $unlock))
            ->assertRedirect(route('admin.billing.index'));

        $this->assertSame(VacancyUnlockStatus::Cancelled, $unlock->fresh()->status);
        $this->assertFalse($vacancy->fresh()->hasPaidCandidateAccess());

        $this->actingAs($admin)
            ->get(route('admin.billing.index'))
            ->assertOk()
            ->assertViewHas('paidCount', 0)
            ->assertDontSee('Voided Role');
    }

    public function test_voided_payments_are_listed_with_the_voided_filter(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $company = Company::factory()->create();
        $paidVacancy = Vacancy::factory()->for($company)->create(['title' => 'Still Paid Role']);
        $this->paidUnlockFor($company, $paidVacancy);
        $voidedVacancy = Vacancy::factory()->for($company)->create(['title' => 'Voided Only Role']);
        $voided = $this->paidUnlockFor($company, $voidedVacancy);
        $voided->update(['status' => VacancyUnlockStatus::Cancelled]);

        $this->actingAs($admin)
            ->get(route('admin.billing.index', ['status' => 'voided']))
            ->assertOk()
            ->assertSee('Voided Only Role')
            ->assertSee('Voided')
            ->assertSee('Mark as paid')
            ->assertDontSee('Still Paid Role');
    }

    public function test_admin_can_restore_a_voided_payment(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $company = Company::factory()->create();
        $vacancy = Vacancy::factory()->for($company)->published()->create();
        $unlock = $this->paidUnlockFor($company, $vacancy);
        $unlock->update(['status' => VacancyUnlockStatus::Cancelled]);

        $this->actingAs($admin)
            ->from(route('admin.billing.index'))
            ->patch(route('admin.billing.restore', $unlock))
            ->assertRedirect(route('admin.billing.index'));

        $this->assertSame(VacancyUnlockStatus::Paid, $unlock->fresh()->status);
        $this->assertTrue($vacancy->fresh()->hasPaidCandidateAccess());
    }

    public function test_non_admin_cannot_void_a_payment(): void
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->create();
        $unlock = $this->paidUnlockFor($company, $vacancy);

        $this->actingAs($employer)
            ->patch(route('admin.billing.void', $unlock))
            ->assertForbidden();

        $this->assertSame(VacancyUnlockStatus::Paid, $unlock->fresh()->status);
    }

    public function test_admin_can_view_jobseeker_payments_segment(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $payment = $this->paidAppointmentPayment();

        $this->actingAs($admin)
            ->get(route('admin.billing.index', ['segment' => 'jobseeker']))
            ->assertOk()
            ->assertSee('Job Seeker Payment')
            ->assertSee('Vacancy Payment')
            ->assertSee('Job seeker funds by month')
            ->assertSee($payment->user->name)
            ->assertSee('USD 100.00')
            ->assertSee('Refund USD 65.00')
            ->assertSee('Pending')
            ->assertDontSee('Mark hired')
            ->assertDontSee('>Amount<')
            ->assertViewHas('jobseekerChartCollected', fn (array $values): bool => (float) end($values) === 100.0)
            ->assertViewHas('jobseekerChartRefunded', fn (array $values): bool => (float) end($values) === 0.0);
    }

    public function test_admin_can_refund_the_refundable_portion_to_a_jobseeker(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $payment = $this->paidAppointmentPayment(mode: 'demo');

        $this->actingAs($admin)
            ->from(route('admin.billing.index', ['segment' => 'jobseeker']))
            ->patch(route('admin.billing.appointments.refund', $payment))
            ->assertRedirect(route('admin.billing.index', ['segment' => 'jobseeker']))
            ->assertSessionHas('status', 'Refunded USD 65.00 to '.$payment->user->name.'.');

        $payment->refresh();
        $this->assertSame(AppointmentPaymentStatus::RefundedPartial, $payment->status);
        $this->assertNotNull($payment->refunded_at);
        $this->assertStringStartsWith('DEMO-REFUND-', $payment->refund_reference);
    }

    public function test_admin_can_refund_a_paypal_sandbox_payment_via_capture_refund(): void
    {
        config([
            'livwork.appointment.gateways.paypal.client_id' => 'paypal-demo-client',
            'livwork.appointment.gateways.paypal.client_secret' => 'paypal-demo-secret',
            'livwork.appointment.gateways.paypal.base_url' => 'https://api-m.sandbox.paypal.com',
        ]);

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'token-123'], 200),
            'https://api-m.sandbox.paypal.com/v2/payments/captures/CAPTURE-1/refund' => Http::response([
                'id' => 'REFUND-1',
                'status' => 'COMPLETED',
            ], 201),
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $payment = $this->paidAppointmentPayment(mode: 'sandbox', gateway: 'paypal');
        $payment->update(['capture_reference' => 'CAPTURE-1']);

        $this->actingAs($admin)
            ->patch(route('admin.billing.appointments.refund', $payment))
            ->assertRedirect();

        $payment->refresh();
        $this->assertSame(AppointmentPaymentStatus::RefundedPartial, $payment->status);
        $this->assertSame('REFUND-1', $payment->refund_reference);
    }

    public function test_hired_and_refunded_jobseeker_payments_do_not_offer_a_refund(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $hired = $this->paidAppointmentPayment();
        $hired->update([
            'interview_status' => 'hired',
            'status' => AppointmentPaymentStatus::Forfeited,
        ]);

        $refunded = $this->paidAppointmentPayment();
        $refunded->update([
            'interview_status' => 'denied',
            'status' => AppointmentPaymentStatus::RefundedPartial,
            'refunded_at' => now(),
            'refund_reference' => 'DEMO-REFUND-TEST',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.billing.index', ['segment' => 'jobseeker', 'status' => 'all']))
            ->assertOk()
            ->assertSee('Hired')
            ->assertSee('Deposit kept')
            ->assertDontSee('Forfeited')
            ->assertSee('Denied')
            ->assertSee('Partially refunded')
            ->assertDontSee('Refund USD')
            ->assertDontSee('Mark hired');
    }

    public function test_non_admin_cannot_refund_a_jobseeker_payment(): void
    {
        $employer = User::factory()->employer()->create();
        $payment = $this->paidAppointmentPayment();

        $this->actingAs($employer)
            ->patch(route('admin.billing.appointments.refund', $payment))
            ->assertForbidden();

        $this->assertSame(AppointmentPaymentStatus::Paid, $payment->fresh()->status);
    }

    private function paidAppointmentPayment(string $gateway = 'paypal', string $mode = 'demo'): AppointmentPayment
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create(['name' => 'Acme Labs']);
        $vacancy = Vacancy::factory()->for($company)->published()->create(['title' => 'Project Manager']);
        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);

        $student = User::factory()->student()->create(['name' => 'Paid Candidate']);
        $profile = StudentProfile::factory()->for($student)->create();

        return AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($profile, 'studentProfile')
            ->for($student, 'user')
            ->paid()
            ->create([
                'gateway' => $gateway,
                'gateway_mode' => $mode,
                'gateway_reference' => 'ORDER-1',
            ]);
    }

    private function paidUnlock(
        int $amount = 2900,
        string $currency = 'GBP',
        ?Carbon $paidAt = null,
        string $reference = 'mock_test',
    ): VacancyUnlock {
        $company = Company::factory()->create();
        $vacancy = Vacancy::factory()->for($company)->create();

        return $this->paidUnlockFor($company, $vacancy, $amount, $currency, $paidAt, $reference);
    }

    private function paidUnlockFor(
        Company $company,
        Vacancy $vacancy,
        int $amount = 2900,
        string $currency = 'GBP',
        ?Carbon $paidAt = null,
        string $reference = 'mock_test',
    ): VacancyUnlock {
        return VacancyUnlock::factory()
            ->for($vacancy, 'vacancy')
            ->for($company, 'company')
            ->paid()
            ->create([
                'amount' => $amount,
                'currency' => $currency,
                'payment_reference' => $reference.'_'.$vacancy->id,
                'paid_at' => $paidAt ?? now(),
            ]);
    }
}
