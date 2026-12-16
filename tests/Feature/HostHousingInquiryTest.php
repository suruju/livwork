<?php

namespace Tests\Feature;

use App\Enums\HousingInquiryStatus;
use App\Models\AccommodationReservation;
use App\Models\HostProfile;
use App\Models\HousingInquiry;
use App\Models\Property;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\HousingInquiryStatusUpdatedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HostHousingInquiryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_host_can_view_inquiries_for_own_properties(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor($host, [], ['title' => 'My visible inquiry room']);
        $this->inquiryFor(
            User::factory()->student()->verifiedHost()->create(),
            [],
            ['title' => 'Another host inquiry room'],
        );

        $this->actingAs($host)
            ->get(route('host.inquiries.index'))
            ->assertOk()
            ->assertSee($inquiry->studentProfile->user->name)
            ->assertSee('My visible inquiry room')
            ->assertDontSee('Another host inquiry room');
    }

    public function test_host_can_view_an_inquiry_detail(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor($host, [
            'message' => 'I am a quiet student looking for a room near campus.',
        ]);

        $this->actingAs($host)
            ->get(route('host.inquiries.show', $inquiry))
            ->assertOk()
            ->assertSee($inquiry->studentProfile->user->name)
            ->assertSee($inquiry->studentProfile->user->email)
            ->assertSee('I am a quiet student looking for a room near campus.')
            ->assertSee('Review inquiry');
    }

    public function test_host_cannot_view_another_hosts_inquiry(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor(User::factory()->student()->verifiedHost()->create());

        $this->actingAs($host)
            ->get(route('host.inquiries.show', $inquiry))
            ->assertNotFound();
    }

    public function test_student_is_notified_when_host_updates_inquiry_status(): void
    {
        Notification::fake();

        $host = $this->host();
        $inquiry = $this->inquiryFor($host);
        $student = $inquiry->studentProfile->user;

        $this->actingAs($host)
            ->patch(route('host.inquiries.status', $inquiry), [
                'status' => HousingInquiryStatus::Accepted->value,
                'host_response' => 'The room is available.',
            ])
            ->assertRedirect();

        Notification::assertSentTo($student, HousingInquiryStatusUpdatedNotification::class,
            fn (HousingInquiryStatusUpdatedNotification $n): bool => $n->toArray($student)['status'] === 'accepted'
                && str_contains($n->toArray($student)['message'], 'accepted your housing inquiry'));

        // Re-saving the same status and response is not a new update.
        $this->actingAs($host)
            ->patch(route('host.inquiries.status', $inquiry), [
                'status' => HousingInquiryStatus::Accepted->value,
                'host_response' => 'The room is available.',
            ])
            ->assertRedirect();

        Notification::assertSentToTimes($student, HousingInquiryStatusUpdatedNotification::class, 1);
    }

    public function test_host_dashboard_open_inquiries_card_links_to_received_inquiries(): void
    {
        $host = $this->host();
        $this->inquiryFor($host);

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('Open inquiries')
            ->assertSee(route('host.inquiries.index'), false);
    }

    public function test_host_can_accept_an_inquiry_and_reply(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor($host);

        $this->actingAs($host)
            ->patch(route('host.inquiries.status', $inquiry), [
                'status' => HousingInquiryStatus::Accepted->value,
                'host_response' => 'The room is available. I will send you the next steps.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Housing inquiry updated.');

        $inquiry->refresh();

        $this->assertSame(HousingInquiryStatus::Accepted, $inquiry->status);
        $this->assertSame('The room is available. I will send you the next steps.', $inquiry->host_response);
        $this->assertNotNull($inquiry->status_updated_at);
    }

    public function test_host_cannot_set_a_student_only_inquiry_status(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor($host);

        $response = $this->actingAs($host)
            ->from(route('host.inquiries.show', $inquiry))
            ->patch(route('host.inquiries.status', $inquiry), [
                'status' => HousingInquiryStatus::Pending->value,
            ]);

        $response->assertRedirect(route('host.inquiries.show', $inquiry));
        $response->assertSessionHasErrors('status');
        $this->assertSame(HousingInquiryStatus::Pending, $inquiry->fresh()->status);
    }

    public function test_host_cannot_update_another_hosts_inquiry(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor(User::factory()->student()->verifiedHost()->create());

        $this->actingAs($host)
            ->patch(route('host.inquiries.status', $inquiry), [
                'status' => HousingInquiryStatus::Accepted->value,
            ])
            ->assertNotFound();

        $this->assertSame(HousingInquiryStatus::Pending, $inquiry->fresh()->status);
    }

    public function test_host_cannot_change_a_withdrawn_inquiry(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor($host, ['status' => HousingInquiryStatus::Withdrawn]);

        $this->actingAs($host)
            ->patch(route('host.inquiries.status', $inquiry), [
                'status' => HousingInquiryStatus::Accepted->value,
            ])
            ->assertForbidden();

        $this->assertSame(HousingInquiryStatus::Withdrawn, $inquiry->fresh()->status);
    }

    public function test_student_cannot_access_host_inquiry_review(): void
    {
        $student = User::factory()->student()->create();
        $inquiry = $this->inquiryFor(User::factory()->student()->verifiedHost()->create());

        $this->actingAs($student)
            ->get(route('host.inquiries.show', $inquiry))
            ->assertForbidden();
    }

    public function test_host_dashboard_shows_recent_inquiries_and_open_count(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor($host, ['status' => HousingInquiryStatus::Pending]);

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('Open inquiries')
            ->assertSee('Recent inquiries')
            ->assertSee($inquiry->studentProfile->user->name);
    }

    public function test_host_sees_reserved_badge_when_inquiry_seeker_has_confirmed_reservation(): void
    {
        $host = $this->host();
        $inquiry = $this->inquiryFor($host, ['status' => HousingInquiryStatus::Accepted]);

        AccommodationReservation::factory()->confirmed()->create([
            'property_id' => $inquiry->property_id,
            'student_profile_id' => $inquiry->student_profile_id,
            'user_id' => $inquiry->studentProfile->user_id,
        ]);

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee($inquiry->studentProfile->user->name)
            ->assertSee('Reserved');

        $this->actingAs($host)
            ->get(route('host.inquiries.index'))
            ->assertOk()
            ->assertSee($inquiry->studentProfile->user->name)
            ->assertSee('Reserved');
    }

    /**
     * @param  array<string, mixed>  $inquiryOverrides
     * @param  array<string, mixed>  $propertyOverrides
     */
    private function inquiryFor(
        User $host,
        array $inquiryOverrides = [],
        array $propertyOverrides = [],
    ): HousingInquiry {
        $hostProfile = $host->hostProfile()->first()
            ?? HostProfile::factory()->for($host)->create();

        $property = Property::factory()
            ->for($hostProfile)
            ->published()
            ->create($propertyOverrides);

        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();

        return HousingInquiry::factory()
            ->for($property)
            ->for($profile, 'studentProfile')
            ->create($inquiryOverrides)
            ->load(['property.hostProfile', 'studentProfile.user']);
    }

    private function host(): User
    {
        return User::factory()->student()->verifiedHost()->create();
    }
}
