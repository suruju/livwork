<?php

namespace Tests\Feature;

use App\Enums\HousingInquiryStatus;
use App\Models\HostProfile;
use App\Models\HousingInquiry;
use App\Models\Property;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\HousingInquiryReceivedNotification;
use App\Notifications\HousingInquiryStatusUpdatedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class StudentHousingInquiryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_can_send_a_housing_inquiry(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property();

        $response = $this->actingAs($student)
            ->post(route('student.housing-inquiries.store', $property), [
                'message' => 'I am moving in September and would like to view the room.',
                'move_in_date' => now()->addMonth()->toDateString(),
                'stay_months' => 6,
                'guests' => 1,
            ]);

        $inquiry = HousingInquiry::query()->firstOrFail();

        $response->assertRedirect(route('student.housing-inquiries.show', $inquiry));
        $response->assertSessionHas('status', 'Housing inquiry sent.');

        $this->assertSame($student->id, $inquiry->studentProfile->user_id);
        $this->assertSame($property->id, $inquiry->property_id);
        $this->assertSame(HousingInquiryStatus::Pending, $inquiry->status);
        $this->assertSame('I am moving in September and would like to view the room.', $inquiry->message);
        $this->assertSame(6, $inquiry->stay_months);
        $this->assertSame(1, $inquiry->guests);
        $this->assertNotNull($inquiry->status_updated_at);
    }

    public function test_host_receives_bell_notification_when_student_sends_inquiry(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property();
        $host = $property->hostProfile->user;

        $payload = [
            'message' => 'I am moving in September and would like to view the room.',
            'move_in_date' => now()->addMonth()->toDateString(),
            'stay_months' => 6,
            'guests' => 1,
        ];

        $this->actingAs($student)
            ->post(route('student.housing-inquiries.store', $property), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'type' => HousingInquiryReceivedNotification::class,
            'notifiable_id' => $host->id,
        ]);

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('sent a housing inquiry for');

        // A duplicate enquiry does not notify again.
        $this->actingAs($student)
            ->post(route('student.housing-inquiries.store', $property), $payload)
            ->assertRedirect();

        $this->assertSame(1, $host->notifications()->where('type', HousingInquiryReceivedNotification::class)->count());
    }

    public function test_host_is_notified_when_student_withdraws_inquiry(): void
    {
        Notification::fake();

        $student = User::factory()->student()->create();
        $inquiry = $this->inquiryFor($student);
        $host = $inquiry->property->hostProfile->user;

        $this->actingAs($student)
            ->patch(route('student.housing-inquiries.withdraw', $inquiry))
            ->assertRedirect();

        Notification::assertSentTo($host, HousingInquiryStatusUpdatedNotification::class,
            fn (HousingInquiryStatusUpdatedNotification $n): bool => $n->toArray($host)['status'] === 'withdrawn'
                && str_contains($n->toArray($host)['message'], 'withdrew their housing inquiry'));
    }

    public function test_student_cannot_send_twice_to_the_same_property(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property();

        $this->actingAs($student)
            ->post(route('student.housing-inquiries.store', $property), [
                'message' => 'First inquiry.',
                'move_in_date' => now()->addMonth()->toDateString(),
                'stay_months' => 6,
                'guests' => 1,
            ]);

        $inquiry = HousingInquiry::query()->firstOrFail();

        $response = $this->actingAs($student)
            ->post(route('student.housing-inquiries.store', $property), [
                'message' => 'Second inquiry.',
                'move_in_date' => now()->addMonths(2)->toDateString(),
                'stay_months' => 9,
                'guests' => 2,
            ]);

        $response->assertRedirect(route('student.housing-inquiries.show', $inquiry));
        $response->assertSessionHas('status', 'You have already enquired about this home.');
        $this->assertDatabaseCount('housing_inquiries', 1);
        $this->assertSame('First inquiry.', $inquiry->fresh()->message);
    }

    public function test_student_cannot_enquire_about_a_draft_property(): void
    {
        $student = User::factory()->student()->create();
        $property = Property::factory()->create(['minimum_stay_months' => 3, 'max_guests' => 2]);

        $this->actingAs($student)
            ->post(route('student.housing-inquiries.store', $property), $this->payload())
            ->assertNotFound();

        $this->assertDatabaseCount('housing_inquiries', 0);
    }

    public function test_student_cannot_enquire_about_a_closed_property(): void
    {
        $student = User::factory()->student()->create();
        $property = Property::factory()->closed()->create(['minimum_stay_months' => 3, 'max_guests' => 2]);

        $this->actingAs($student)
            ->post(route('student.housing-inquiries.store', $property), $this->payload())
            ->assertNotFound();

        $this->assertDatabaseCount('housing_inquiries', 0);
    }

    public function test_guest_cannot_send_a_housing_inquiry(): void
    {
        $property = $this->property();

        $this->post(route('student.housing-inquiries.store', $property), $this->payload())
            ->assertRedirect(route('login'));
    }

    public function test_employer_cannot_send_a_housing_inquiry(): void
    {
        $employer = User::factory()->employer()->create();
        $property = $this->property();

        $this->actingAs($employer)
            ->post(route('student.housing-inquiries.store', $property), $this->payload())
            ->assertForbidden();
    }

    public function test_housing_inquiry_validation_respects_the_property_limits(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property(['minimum_stay_months' => 3, 'max_guests' => 2]);

        $response = $this->actingAs($student)
            ->from(route('housing.show', $property))
            ->post(route('student.housing-inquiries.store', $property), [
                'message' => str_repeat('a', 2001),
                'move_in_date' => now()->subDay()->toDateString(),
                'stay_months' => 1,
                'guests' => 3,
            ]);

        $response->assertRedirect(route('housing.show', $property));
        $response->assertSessionHasErrors(['message', 'move_in_date', 'stay_months', 'guests']);
        $this->assertDatabaseCount('housing_inquiries', 0);
    }

    public function test_student_can_view_own_housing_inquiries(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property(['title' => 'Sunny room near campus']);
        $this->inquiryFor($student, $property);
        $property->load('hostProfile.user');

        $this->actingAs($student)
            ->get(route('student.housing-inquiries.index'))
            ->assertOk()
            ->assertSee('Sunny room near campus')
            ->assertSee($property->hostProfile->user->name);
    }

    public function test_student_can_view_own_housing_inquiry_detail(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property(['title' => 'Sunny room near campus']);
        $inquiry = $this->inquiryFor($student, $property, [
            'message' => 'Could I move in a week early?',
        ]);

        $this->actingAs($student)
            ->get(route('student.housing-inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee('Sunny room near campus')
            ->assertSee('Could I move in a week early?')
            ->assertSee('Withdraw inquiry');
    }

    public function test_student_cannot_view_another_students_housing_inquiry(): void
    {
        $student = User::factory()->student()->create();
        $inquiry = $this->inquiryFor(User::factory()->student()->create());

        $this->actingAs($student)
            ->get(route('student.housing-inquiries.show', $inquiry))
            ->assertNotFound();
    }

    public function test_student_can_withdraw_a_pending_housing_inquiry(): void
    {
        $student = User::factory()->student()->create();
        $inquiry = $this->inquiryFor($student);

        $this->actingAs($student)
            ->patch(route('student.housing-inquiries.withdraw', $inquiry))
            ->assertRedirect()
            ->assertSessionHas('status', 'Housing inquiry withdrawn.');

        $inquiry->refresh();

        $this->assertSame(HousingInquiryStatus::Withdrawn, $inquiry->status);
        $this->assertNotNull($inquiry->status_updated_at);
    }

    public function test_student_cannot_withdraw_a_declined_housing_inquiry(): void
    {
        $student = User::factory()->student()->create();
        $inquiry = $this->inquiryFor($student, null, ['status' => HousingInquiryStatus::Declined]);

        $this->actingAs($student)
            ->patch(route('student.housing-inquiries.withdraw', $inquiry))
            ->assertForbidden();

        $this->assertSame(HousingInquiryStatus::Declined, $inquiry->fresh()->status);
    }

    public function test_student_cannot_withdraw_another_students_housing_inquiry(): void
    {
        $student = User::factory()->student()->create();
        $inquiry = $this->inquiryFor(User::factory()->student()->create());

        $this->actingAs($student)
            ->patch(route('student.housing-inquiries.withdraw', $inquiry))
            ->assertNotFound();

        $this->assertSame(HousingInquiryStatus::Pending, $inquiry->fresh()->status);
    }

    public function test_property_page_no_longer_shows_the_inquiry_card(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property();

        $this->actingAs($student)
            ->get(route('housing.show', $property))
            ->assertOk()
            ->assertDontSee('Enquire about this room')
            ->assertDontSee('Send inquiry');
    }

    public function test_property_page_no_longer_shows_an_existing_inquiry_status(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property();
        $this->inquiryFor($student, $property, ['status' => HousingInquiryStatus::Reviewing]);

        $this->actingAs($student)
            ->get(route('housing.show', $property))
            ->assertOk()
            ->assertDontSee('Your inquiry')
            ->assertDontSee('View inquiry');
    }

    public function test_property_page_shows_no_login_prompt_cards_to_guests(): void
    {
        $property = $this->property();

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertDontSee('Enquire about this room')
            ->assertDontSee('Reserve this home')
            ->assertDontSee('About your host');
    }

    public function test_inquiry_page_shows_reserve_card_above_home_summary(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property([
            'accepts_reservations' => true,
            'protection_agreement_accepted_at' => now(),
        ]);
        $this->inquiryFor($student, $property);

        $this->actingAs($student)
            ->get(route('student.housing-inquiries.show', HousingInquiry::query()->firstOrFail()))
            ->assertOk()
            ->assertSeeInOrder(['Reserve this home', 'Home summary'])
            ->assertSee('This is a protected reservation.')
            ->assertSee('Pay protection deposit and request reservation');
    }

    public function test_inquiry_page_hides_reserve_card_when_home_does_not_accept_reservations(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property();
        $inquiry = $this->inquiryFor($student, $property);

        $this->actingAs($student)
            ->get(route('student.housing-inquiries.show', $inquiry))
            ->assertOk()
            ->assertDontSee('Reserve this home');
    }

    public function test_student_dashboard_shows_housing_inquiry_summary(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property(['title' => 'Sunny room near campus']);
        $this->inquiryFor($student, $property);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Housing inquiries')
            ->assertSee('Sunny room near campus')
            ->assertSee('1 active inquiry');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function property(array $overrides = []): Property
    {
        $host = User::factory()->student()->verifiedHost()->create();
        $hostProfile = HostProfile::factory()->for($host)->create();

        return Property::factory()
            ->for($hostProfile)
            ->published()
            ->create(array_merge([
                'minimum_stay_months' => 3,
                'max_guests' => 2,
            ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function inquiryFor(User $student, ?Property $property = null, array $overrides = []): HousingInquiry
    {
        $property ??= $this->property();

        $profile = StudentProfile::factory()->for($student)->create();

        return HousingInquiry::factory()
            ->for($property)
            ->for($profile, 'studentProfile')
            ->create($overrides)
            ->load(['property.hostProfile.user', 'studentProfile.user']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'message' => 'I would like to ask about this room.',
            'move_in_date' => now()->addMonth()->toDateString(),
            'stay_months' => 6,
            'guests' => 1,
        ];
    }
}
