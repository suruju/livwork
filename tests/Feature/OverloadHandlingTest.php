<?php

namespace Tests\Feature;

use App\Enums\AppointmentReminderStage;
use App\Models\AppointmentPayment;
use App\Models\MeetingRequest;
use App\Models\User;
use App\Notifications\AppointmentRejectedNotification;
use App\Notifications\AppointmentReminderNotification;
use App\Notifications\AppointmentRescheduledNotification;
use App\Notifications\AppointmentScheduledMailNotification;
use App\Notifications\AppointmentScheduledNotification;
use App\Notifications\MeetingAppointmentRequestedMailNotification;
use App\Notifications\MeetingAppointmentRequestedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OverloadHandlingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_throttle_shows_friendly_wait_page_with_retry_after(): void
    {
        $user = User::factory()->student()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(429)
            ->assertSee('Too many attempts')
            ->assertSee('Please wait');

        $this->assertNotEmpty($response->headers->get('Retry-After'));
        $this->assertGuest();
    }

    public function test_login_throttle_applies_per_email_across_ips(): void
    {
        $user = User::factory()->student()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.($attempt + 1)])
                ->post('/login', [
                    'email' => $user->email,
                    'password' => 'wrong-password',
                ])->assertSessionHasErrors('email');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertStatus(429);
    }

    public function test_admission_control_serves_busy_page_when_saturated(): void
    {
        config(['admission.max_concurrent' => 1]);
        Cache::forever('admission:in-flight', 5);

        $response = $this->get('/');

        $response->assertStatus(503)
            ->assertSee('LivWork is busy right now')
            ->assertSee('Please wait');

        $retryAfter = (int) $response->headers->get('Retry-After');

        $this->assertGreaterThanOrEqual(5, $retryAfter);
        $this->assertLessThanOrEqual(15, $retryAfter);
    }

    public function test_admission_control_returns_json_for_json_requests(): void
    {
        config(['admission.max_concurrent' => 1]);
        Cache::forever('admission:in-flight', 5);

        $this->getJson('/')
            ->assertStatus(503)
            ->assertJsonPath('message', 'LivWork is busy right now. Please wait a few seconds and try again.');
    }

    public function test_admission_slot_is_released_after_a_normal_request(): void
    {
        config(['admission.max_concurrent' => 100]);

        $this->get(route('login'))->assertOk();

        $this->assertFalse(Cache::has('admission:in-flight'));
    }

    public function test_health_check_is_exempt_from_admission_control(): void
    {
        config(['admission.max_concurrent' => 1]);
        Cache::forever('admission:in-flight', 5);

        $this->get('/up')->assertOk();
    }

    public function test_mail_bearing_notifications_are_queued(): void
    {
        $meetingRequest = MeetingRequest::factory()->create();
        $payment = AppointmentPayment::factory()->create();
        $candidate = User::factory()->student()->create();

        // The database-only appointment-request notification stays synchronous
        // on purpose: the appointment flow depends on its row existing at once.
        // Its email companion is queued like every other mail notification.
        $this->assertNotInstanceOf(ShouldQueue::class, new MeetingAppointmentRequestedNotification($meetingRequest));
        $this->assertInstanceOf(ShouldQueue::class, new MeetingAppointmentRequestedMailNotification($meetingRequest));

        $this->assertInstanceOf(ShouldQueue::class, new AppointmentReminderNotification($payment, AppointmentReminderStage::OneDay));
        $this->assertInstanceOf(ShouldQueue::class, new AppointmentRescheduledNotification($payment, now()->addDay()));
        // Likewise the scheduled-appointment bell notification is synchronous;
        // only its mail companion is queued.
        $this->assertNotInstanceOf(ShouldQueue::class, new AppointmentScheduledNotification($payment));
        $this->assertInstanceOf(ShouldQueue::class, new AppointmentScheduledMailNotification($payment));
        $this->assertInstanceOf(ShouldQueue::class, new AppointmentRejectedNotification($meetingRequest, $candidate, 'Cannot attend'));

        Queue::fake();

        $candidate->notify(new AppointmentRejectedNotification($meetingRequest, $candidate, 'Cannot attend'));

        Queue::assertPushed(SendQueuedNotifications::class);
    }

    public function test_auth_pages_have_a_single_h1_and_nav_marks_current_page(): void
    {
        $login = $this->get(route('login'))->assertOk();

        $this->assertSame(1, substr_count($login->getContent(), '<h1'));

        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('aria-current="page"', false);
    }

    public function test_header_dropdowns_do_not_claim_menu_roles(): void
    {
        $user = User::factory()->student()->create();

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertDontSee('role="menu"', false)
            ->assertDontSee('role="menuitem"', false);
    }
}
