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
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminRefundTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_sees_refund_navigation_with_pending_and_refunded_submenus(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->get(route('admin.refunds.index'))
            ->assertOk()
            ->assertSee('Refunds')
            ->assertSee('Pending')
            ->assertSee('Refunded')
            ->assertViewHas('segment', 'pending');
    }

    public function test_pending_list_shows_denied_paid_jobseekers_awaiting_refund(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $denied = $this->appointmentPayment(interviewStatus: 'denied', name: 'Denied Candidate');
        $pendingInterview = $this->appointmentPayment(interviewStatus: 'pending', name: 'Pending Interview Candidate');
        $hired = $this->appointmentPayment(interviewStatus: 'hired', name: 'Hired Candidate');
        $hired->update(['status' => AppointmentPaymentStatus::Forfeited]);

        $refunded = $this->appointmentPayment(interviewStatus: 'denied', name: 'Already Refunded Candidate');
        $refunded->update([
            'status' => AppointmentPaymentStatus::RefundedPartial,
            'refunded_at' => now(),
            'refund_reference' => 'DEMO-REFUND-DONE',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.refunds.index', ['segment' => 'pending']))
            ->assertOk()
            ->assertSee('Denied Candidate')
            ->assertSee('Refund USD 65.00')
            ->assertSee('Denied')
            ->assertDontSee('Pending Interview Candidate')
            ->assertDontSee('Hired Candidate')
            ->assertDontSee('Already Refunded Candidate')
            ->assertViewHas('pendingCount', 1)
            ->assertViewHas('pendingTotalLabel', 'USD 65.00')
            ->assertViewHas('refundedCount', 1)
            ->assertViewHas('refundedTotalLabel', 'USD 65.00');
    }

    public function test_refunded_list_shows_jobseekers_whose_refund_was_processed(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $denied = $this->appointmentPayment(interviewStatus: 'denied', name: 'Still Waiting Candidate');

        $refunded = $this->appointmentPayment(interviewStatus: 'denied', name: 'Refunded Candidate');
        $refunded->update([
            'status' => AppointmentPaymentStatus::RefundedPartial,
            'refunded_at' => now()->subDay(),
            'refund_reference' => 'DEMO-REFUND-DONE',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.refunds.index', ['segment' => 'refunded']))
            ->assertOk()
            ->assertSee('Refunded Candidate')
            ->assertSee('Partially refunded')
            ->assertSee('DEMO-REFUND-DONE')
            ->assertSee('Refunded '.now()->subDay()->format('j M Y'))
            ->assertDontSee('Still Waiting Candidate')
            ->assertDontSee('Refund USD')
            ->assertViewHas('segment', 'refunded');
    }

    public function test_admin_can_refund_a_denied_jobseeker_from_the_pending_list(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $payment = $this->appointmentPayment(interviewStatus: 'denied', mode: 'demo');

        $this->actingAs($admin)
            ->from(route('admin.refunds.index', ['segment' => 'pending']))
            ->patch(route('admin.refunds.refund', $payment))
            ->assertRedirect(route('admin.refunds.index', ['segment' => 'pending']))
            ->assertSessionHas('status', 'Refunded USD 65.00 to '.$payment->user->name.'.');

        $payment->refresh();
        $this->assertSame(AppointmentPaymentStatus::RefundedPartial, $payment->status);
        $this->assertNotNull($payment->refunded_at);
        $this->assertStringStartsWith('DEMO-REFUND-', $payment->refund_reference);

        $this->actingAs($admin)
            ->get(route('admin.refunds.index', ['segment' => 'pending']))
            ->assertOk()
            ->assertSee('No pending refunds')
            ->assertDontSee('Refund USD 65.00')
            ->assertViewHas('pendingCount', 0);

        $this->actingAs($admin)
            ->get(route('admin.refunds.index', ['segment' => 'refunded']))
            ->assertOk()
            ->assertSee($payment->user->name);
    }

    public function test_non_admin_cannot_view_or_refund_from_the_refunds_section(): void
    {
        $employer = User::factory()->employer()->create();
        $payment = $this->appointmentPayment(interviewStatus: 'denied');

        $this->actingAs($employer)
            ->get(route('admin.refunds.index'))
            ->assertForbidden();

        $this->actingAs($employer)
            ->patch(route('admin.refunds.refund', $payment))
            ->assertForbidden();

        $this->assertSame(AppointmentPaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_refund_search_filters_by_candidate_name(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->appointmentPayment(interviewStatus: 'denied', name: 'Alpha Candidate');
        $this->appointmentPayment(interviewStatus: 'denied', name: 'Beta Candidate');

        $this->actingAs($admin)
            ->get(route('admin.refunds.index', ['segment' => 'pending', 'search' => 'Alpha']))
            ->assertOk()
            ->assertSee('Alpha Candidate')
            ->assertDontSee('Beta Candidate')
            ->assertViewHas('search', 'Alpha');
    }

    private function appointmentPayment(string $interviewStatus, string $name = 'Denied Candidate', string $mode = 'demo'): AppointmentPayment
    {
        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create(['name' => 'Acme Labs']);
        $vacancy = Vacancy::factory()->for($company)->published()->create(['title' => 'Project Manager']);
        $meetingRequest = MeetingRequest::factory()
            ->for($vacancy)
            ->for($company)
            ->create(['requested_by' => $employer->id]);

        $student = User::factory()->student()->create(['name' => $name]);
        $profile = StudentProfile::factory()->for($student)->create();

        return AppointmentPayment::factory()
            ->for($meetingRequest)
            ->for($vacancy)
            ->for($company)
            ->for($profile, 'studentProfile')
            ->for($student, 'user')
            ->paid()
            ->create([
                'gateway_mode' => $mode,
                'gateway_reference' => 'ORDER-1',
                'interview_status' => $interviewStatus,
            ]);
    }
}
