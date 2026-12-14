<?php

namespace Tests\Feature;

use App\Enums\HousingInquiryStatus;
use App\Models\HostProfile;
use App\Models\HousingInquiry;
use App\Models\HousingInquiryMessage;
use App\Models\Property;
use App\Models\StudentProfile;
use App\Models\User;
use App\Notifications\HousingInquiryMessageReceivedNotification;
use App\Notifications\HousingInquiryReceivedNotification;
use App\Notifications\HousingInquiryStatusUpdatedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HousingInquiryChatTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_message_creates_thread_message_and_notifies_host_bell_immediately(): void
    {
        $student = User::factory()->student()->create();
        $inquiry = $this->inquiryFor($student);
        $host = $inquiry->property->hostProfile->user;

        $response = $this->actingAs($student)->post(route('student.housing-inquiries.messages.store', $inquiry), [
            'body' => 'Hi, is a viewing possible this week?',
        ]);

        $response->assertRedirect(route('student.housing-inquiries.show', ['inquiry' => $inquiry, 'chat' => 1]));

        $this->assertDatabaseHas('housing_inquiry_messages', [
            'housing_inquiry_id' => $inquiry->id,
            'sender_id' => $student->id,
            'body' => 'Hi, is a viewing possible this week?',
        ]);

        $notification = $host->notifications()->where('type', HousingInquiryMessageReceivedNotification::class)->first();
        $this->assertNotNull($notification);
        $this->assertNull($notification->read_at);
        $this->assertSame($inquiry->id, $notification->data['housing_inquiry_id']);

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('sent you a message about');
    }

    public function test_host_reply_notifies_student_and_notification_opens_chat(): void
    {
        $host = User::factory()->student()->verifiedHost()->create();
        $inquiry = $this->inquiryForHost($host);
        $student = $inquiry->studentProfile->user;

        $response = $this->actingAs($host)->post(route('host.inquiries.messages.store', $inquiry), [
            'body' => 'Yes, Saturday afternoon works.',
        ]);

        $response->assertRedirect(route('host.inquiries.show', ['inquiry' => $inquiry, 'chat' => 1]));

        $notification = $student->notifications()->where('type', HousingInquiryMessageReceivedNotification::class)->firstOrFail();

        $this->actingAs($student)
            ->post(route('notifications.read', $notification))
            ->assertRedirect(route('student.housing-inquiries.show', ['inquiry' => $inquiry->id, 'chat' => 1]));

        $this->actingAs($student)
            ->get(route('student.housing-inquiries.show', ['inquiry' => $inquiry, 'chat' => 1]))
            ->assertOk()
            ->assertSee('Yes, Saturday afternoon works.')
            ->assertSee('Open chat');
    }

    public function test_chat_message_requires_body_and_respects_ownership(): void
    {
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $inquiry = $this->inquiryFor($student);

        $this->actingAs($student)
            ->from(route('student.housing-inquiries.show', $inquiry))
            ->post(route('student.housing-inquiries.messages.store', $inquiry), ['body' => ''])
            ->assertRedirect(route('student.housing-inquiries.show', $inquiry))
            ->assertSessionHasErrors('body');

        $this->actingAs($otherStudent)
            ->post(route('student.housing-inquiries.messages.store', $inquiry), ['body' => 'Hi'])
            ->assertNotFound();

        $this->assertDatabaseCount('housing_inquiry_messages', 0);
    }

    public function test_initial_inquiry_message_is_seeded_into_thread(): void
    {
        $student = User::factory()->student()->create();
        $property = $this->property();

        $this->actingAs($student)
            ->post(route('student.housing-inquiries.store', $property), [
                'message' => 'I am interested in this room.',
                'move_in_date' => now()->addMonth()->toDateString(),
                'stay_months' => 6,
                'guests' => 1,
            ])
            ->assertRedirect();

        $inquiry = HousingInquiry::query()->firstOrFail();
        $message = HousingInquiryMessage::query()->firstOrFail();

        $this->assertSame($inquiry->id, $message->housing_inquiry_id);
        $this->assertSame($student->id, $message->sender_id);
        $this->assertSame('I am interested in this room.', $message->body);
    }

    private function inquiryFor(User $student): HousingInquiry
    {
        $property = $this->property();
        $profile = StudentProfile::factory()->for($student)->create();

        return HousingInquiry::factory()
            ->for($property)
            ->for($profile, 'studentProfile')
            ->create()
            ->load(['property.hostProfile.user', 'studentProfile.user']);
    }

    private function inquiryForHost(User $host): HousingInquiry
    {
        $hostProfile = $host->hostProfile()->first() ?? HostProfile::factory()->for($host)->create();
        $property = Property::factory()->for($hostProfile)->published()->create();
        $student = User::factory()->student()->create();
        $profile = StudentProfile::factory()->for($student)->create();

        return HousingInquiry::factory()->for($property)->for($profile, 'studentProfile')->create()
            ->load(['property.hostProfile.user', 'studentProfile.user']);
    }

    private function property(): Property
    {
        $host = User::factory()->student()->verifiedHost()->create();
        $hostProfile = HostProfile::factory()->for($host)->create();

        return Property::factory()->for($hostProfile)->published()->create([
            'minimum_stay_months' => 3,
            'max_guests' => 2,
        ]);
    }
}
