<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AdminConversation;
use App\Models\AdminRole;
use App\Models\User;
use App\Notifications\AdminMessageReceivedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminChatTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_can_message_the_admin_team_and_admins_with_chat_access_are_notified(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $chatStaff = $this->staffWithSegments(['chat' => 'view']);
        $billingStaff = $this->staffWithSegments(['billing' => 'manage']);
        $student = User::factory()->student()->create(['name' => 'Alice Student']);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee(route('messages.index'));

        $this->actingAs($student)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('Chat with the admin team')
            ->assertSee('No messages yet');

        $this->actingAs($student)
            ->post(route('messages.store'), [
                'body' => 'I need help with my account.',
            ])
            ->assertRedirect(route('messages.index'))
            ->assertSessionHas('status');

        $conversation = AdminConversation::query()
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertNotNull($conversation->last_message_at);
        $this->assertNotNull($conversation->user_last_read_at);
        $this->assertNull($conversation->admin_last_read_at);

        $this->assertDatabaseHas('admin_messages', [
            'admin_conversation_id' => $conversation->id,
            'sender_id' => $student->id,
            'body' => 'I need help with my account.',
        ]);

        $this->assertSame(1, $superAdmin->notifications()->count());
        $this->assertSame(1, $chatStaff->notifications()->count());
        $this->assertSame(0, $billingStaff->notifications()->count());

        $notification = $superAdmin->notifications()->first();
        $this->assertSame($conversation->id, $notification->data['admin_conversation_id']);
        $this->assertStringContainsString('sent a message to the admin team', $notification->data['message']);

        $this->actingAs($student)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('I need help with my account.');
    }

    public function test_admin_chat_list_can_be_filtered_by_user_category(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Alice Student']);
        $employer = User::factory()->employer()->create(['name' => 'Bob Employer']);
        $host = User::factory()->host()->create(['name' => 'Carol Host']);

        $this->conversationWithMessage($student, 'Student hello');
        $this->conversationWithMessage($employer, 'Employer hello');
        $this->conversationWithMessage($host, 'Host hello');

        $this->actingAs($admin)
            ->get(route('admin.chats.index'))
            ->assertOk()
            ->assertSee(route('admin.chats.index'))
            ->assertSee('All categories')
            ->assertSee('Alice Student')
            ->assertSee('Bob Employer')
            ->assertSee('Carol Host')
            ->assertSee('Student hello')
            ->assertViewHas('counts', [
                'all' => 3,
                'student' => 1,
                'employer' => 1,
                'host' => 1,
            ]);

        $this->actingAs($admin)
            ->get(route('admin.chats.index', ['category' => UserRole::Student->value]))
            ->assertOk()
            ->assertSee('Alice Student')
            ->assertDontSee('Bob Employer')
            ->assertDontSee('Carol Host')
            ->assertViewHas('selectedCategory', UserRole::Student);

        $this->actingAs($admin)
            ->get(route('admin.chats.index', ['category' => UserRole::Employer->value]))
            ->assertOk()
            ->assertSee('Bob Employer')
            ->assertDontSee('Alice Student')
            ->assertDontSee('Carol Host');

        $this->actingAs($admin)
            ->get(route('admin.chats.index', ['category' => UserRole::Admin->value]))
            ->assertOk()
            ->assertSee('Alice Student')
            ->assertSee('Bob Employer')
            ->assertSee('Carol Host')
            ->assertViewHas('selectedCategory', null);
    }

    public function test_admin_reply_is_visible_to_the_user_and_links_the_notification_to_the_user_chat(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Support Admin']);
        $student = User::factory()->student()->create(['name' => 'Alice Student']);
        $conversation = $this->conversationWithMessage($student, 'Please help');

        $this->actingAs($admin)
            ->get(route('admin.chats.index'))
            ->assertOk()
            ->assertSee('Alice Student')
            ->assertSee('Please help')
            ->assertSee('1 unread')
            ->assertSee(route('admin.chats.show', $conversation));

        $this->actingAs($admin)
            ->get(route('admin.chats.show', $conversation))
            ->assertOk()
            ->assertSee('Conversation with Alice Student')
            ->assertSee('Please help');

        $this->assertNotNull($conversation->fresh()->admin_last_read_at);

        $this->actingAs($admin)
            ->get(route('admin.chats.index'))
            ->assertOk()
            ->assertDontSee('1 unread');

        $this->actingAs($admin)
            ->post(route('admin.chats.messages.store', $conversation), [
                'body' => 'We are on it.',
            ])
            ->assertRedirect(route('admin.chats.show', $conversation))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('admin_messages', [
            'admin_conversation_id' => $conversation->id,
            'sender_id' => $admin->id,
            'body' => 'We are on it.',
        ]);

        $notification = $student->notifications()
            ->where('type', AdminMessageReceivedNotification::class)
            ->first();

        $this->assertNotNull($notification);
        $this->assertNull($notification->read_at);
        $this->assertSame($conversation->id, $notification->data['admin_conversation_id']);
        $this->assertStringContainsString('replied to your message', $notification->data['message']);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('replied to your message');

        $this->actingAs($student)
            ->post(route('notifications.read', $notification))
            ->assertRedirect(route('messages.index'));

        $this->actingAs($student)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('Please help')
            ->assertSee('We are on it.');
    }

    public function test_chat_access_requires_the_chat_admin_segment_and_validates_message_bodies(): void
    {
        $student = User::factory()->student()->create();
        $conversation = $this->conversationWithMessage($student, 'Existing message');

        $adminWithoutChat = $this->staffWithSegments(['billing' => 'manage']);
        $chatViewer = $this->staffWithSegments(['chat' => 'view']);
        $chatManager = $this->staffWithSegments(['chat' => 'manage']);

        $this->get(route('admin.chats.index'))->assertRedirect(route('login'));

        $this->actingAs($student)
            ->get(route('admin.chats.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.chats.show', $conversation))
            ->assertForbidden();

        $this->actingAs($adminWithoutChat)
            ->get(route('admin.chats.index'))
            ->assertForbidden();

        $this->actingAs($chatViewer)
            ->get(route('admin.chats.index'))
            ->assertOk()
            ->assertSee($student->name)
            ->assertDontSee(route('admin.chats.create'));

        $this->actingAs($chatViewer)
            ->get(route('admin.chats.create'))
            ->assertForbidden();

        $this->actingAs($chatViewer)
            ->get(route('admin.chats.show', $conversation))
            ->assertOk()
            ->assertSee('view-only access to chats');

        $this->actingAs($chatViewer)
            ->post(route('admin.chats.messages.store', $conversation), ['body' => 'Not allowed'])
            ->assertForbidden();

        $this->actingAs($chatManager)
            ->post(route('admin.chats.messages.store', $conversation), ['body' => 'Allowed reply'])
            ->assertRedirect(route('admin.chats.show', $conversation));

        $this->assertDatabaseHas('admin_messages', [
            'admin_conversation_id' => $conversation->id,
            'sender_id' => $chatManager->id,
            'body' => 'Allowed reply',
        ]);

        $freshStudent = User::factory()->student()->create();

        $this->actingAs($freshStudent)
            ->from(route('messages.index'))
            ->post(route('messages.store'), ['body' => ''])
            ->assertRedirect(route('messages.index'))
            ->assertSessionHasErrors('body');

        $this->assertDatabaseMissing('admin_conversations', ['user_id' => $freshStudent->id]);

        $this->actingAs($chatViewer)
            ->get(route('messages.index'))
            ->assertRedirect(route('admin.chats.index'));

        $this->actingAs($adminWithoutChat)
            ->get(route('messages.index'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_start_a_chat_from_the_user_account_page(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Alice Student']);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $student))
            ->assertOk()
            ->assertSee(route('admin.chats.start', $student))
            ->assertSee('Message user');

        $this->actingAs($admin)
            ->post(route('admin.chats.start', $student))
            ->assertRedirect();

        $conversation = AdminConversation::query()
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.chats.start', $student))
            ->assertRedirect(route('admin.chats.show', $conversation));

        $this->assertSame(1, AdminConversation::query()->where('user_id', $student->id)->count());

        $this->actingAs($admin)
            ->get(route('admin.chats.show', $conversation))
            ->assertOk()
            ->assertSee('No messages yet');

        $this->actingAs($admin)
            ->post(route('admin.chats.messages.store', $conversation), [
                'body' => 'Welcome to LivWork support.',
            ])
            ->assertRedirect(route('admin.chats.show', $conversation));

        $this->assertSame(1, $student->notifications()->count());
    }

    public function test_admin_can_find_and_start_a_new_chat_from_the_chats_inbox(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Alice Student']);
        $employer = User::factory()->employer()->create(['name' => 'Bob Employer']);
        $otherAdmin = User::factory()->admin()->create(['name' => 'Other Admin']);

        $this->actingAs($admin)
            ->get(route('admin.chats.index'))
            ->assertOk()
            ->assertSee('Start new chat')
            ->assertSee(route('admin.chats.create'));

        $this->actingAs($admin)
            ->get(route('admin.chats.create'))
            ->assertOk()
            ->assertSee('Start a chat')
            ->assertSee($student->name)
            ->assertSee($employer->name)
            ->assertDontSee($otherAdmin->name)
            ->assertSee(route('admin.chats.start', $student))
            ->assertDontSee(route('admin.chats.start', $otherAdmin));

        $this->actingAs($admin)
            ->get(route('admin.chats.create', ['search' => 'Alice']))
            ->assertOk()
            ->assertSee($student->name)
            ->assertDontSee($employer->name);

        $this->actingAs($admin)
            ->post(route('admin.chats.start', $student))
            ->assertRedirect();

        $conversation = AdminConversation::query()
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.chats.create', ['search' => 'Alice']))
            ->assertOk()
            ->assertSee('Conversation started')
            ->assertSee(route('admin.chats.show', $conversation))
            ->assertDontSee(route('admin.chats.start', $student));

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Alice']))
            ->assertOk()
            ->assertSee(route('admin.chats.start', $student))
            ->assertSee('Chat');
    }

    private function conversationWithMessage(User $user, string $body): AdminConversation
    {
        $conversation = AdminConversation::factory()->create([
            'user_id' => $user->id,
            'last_message_at' => now(),
        ]);

        $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => $body,
        ]);

        return $conversation;
    }

    /**
     * @param  array<string, string>  $segments
     */
    private function staffWithSegments(array $segments): User
    {
        $role = AdminRole::factory()->create(['segments' => $segments]);

        return User::factory()->admin()->create([
            'staff_role_id' => $role->id,
        ]);
    }
}
