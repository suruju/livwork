<?php

namespace Tests\Feature;

use App\Enums\AppointmentPaymentStatus;
use App\Enums\UserRole;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\MeetingRequest;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminDashboardChartTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_dashboard_shows_combined_collected_and_refunded_chart_data(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create();
        $vacancy = Vacancy::factory()->for($company)->published()->create();

        VacancyUnlock::factory()
            ->for($vacancy, 'vacancy')
            ->for($company, 'company')
            ->paid()
            ->create(['amount' => 2900, 'currency' => 'GBP', 'paid_at' => now()]);

        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);

        $this->appointmentPayment($employer, $company, $vacancy, $meetingRequest);

        $refunded = $this->appointmentPayment($employer, $company, $vacancy, $meetingRequest);
        $refunded->update([
            'status' => AppointmentPaymentStatus::RefundedPartial,
            'refunded_at' => now(),
            'refund_reference' => 'DEMO-REFUND-TEST',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Collected funds by month')
            ->assertSee('Total collected')
            ->assertSee('Refunded')
            ->assertViewHas('chartTotals', fn (array $values): bool => (float) end($values) === 229.0)
            ->assertViewHas('chartRefunded', fn (array $values): bool => (float) end($values) === 65.0);
    }

    private function appointmentPayment(User $employer, Company $company, Vacancy $vacancy, ?MeetingRequest $meetingRequest = null): AppointmentPayment
    {
        $meetingRequest ??= MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);

        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();

        return AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($profile, 'studentProfile')
            ->for($student, 'user')
            ->paid()
            ->create(['paid_at' => now()]);
    }
}
