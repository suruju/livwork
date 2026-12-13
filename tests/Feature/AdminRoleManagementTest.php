<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\AppointmentPayment;
use App\Models\Company;
use App\Models\StudentProfile;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyUnlock;
use App\Notifications\MeetingRequestSubmittedNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminRoleManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_role_management_root_redirects_to_role_manage_with_submenus(): void
    {
        $superAdmin = User::factory()->admin()->create();

        $this->actingAs($superAdmin)
            ->get(route('admin.role-management.index'))
            ->assertRedirect(route('admin.role-management.roles.index'));

        $this->actingAs($superAdmin)
            ->get(route('admin.role-management.roles.index'))
            ->assertOk()
            ->assertSee('Role Manage')
            ->assertSee('Staff Manage')
            ->assertSeeInOrder(['Create role', 'Staff roles'])
            ->assertSee(route('admin.role-management.staff.index'), false);

        $this->actingAs($superAdmin)
            ->get(route('admin.role-management.staff.index'))
            ->assertOk()
            ->assertSee('Staff users')
            ->assertSee('Create staff user');
    }

    public function test_super_admin_can_create_a_role_and_staff_user_with_segment_access(): void
    {
        $superAdmin = User::factory()->admin()->create();

        $this->actingAs($superAdmin)
            ->post(route('admin.role-management.roles.store'), [
                'name' => 'Finance',
                'description' => 'Billing and refunds',
                'segments' => ['overview' => 'view', 'billing' => 'manage', 'refunds' => 'manage'],
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Staff role created.');

        $role = AdminRole::query()->where('slug', 'finance')->firstOrFail();
        $this->assertSame('manage', $role->segmentLevel('billing'));
        $this->assertSame('none', $role->segmentLevel('users'));

        $this->actingAs($superAdmin)
            ->post(route('admin.role-management.staff.store'), [
                'name' => 'Fiona Finance',
                'email' => 'fiona@example.com',
                'password' => 'StaffPassword123!',
                'password_confirmation' => 'StaffPassword123!',
                'staff_role_id' => $role->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Staff user created.');

        $staff = User::query()->where('email', 'fiona@example.com')->firstOrFail();
        $this->assertTrue($staff->isAdmin());
        $this->assertSame($role->id, $staff->staff_role_id);
        $this->assertNotNull($staff->email_verified_at);
        $this->assertTrue(Hash::check('StaffPassword123!', $staff->password));

        $this->actingAs($staff)
            ->get(route('admin.billing.index'))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_staff_without_overview_is_redirected_to_first_permitted_segment(): void
    {
        $billingOnly = $this->staffWithSegments(['billing' => 'view']);

        $this->actingAs($billingOnly)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.billing.index', ['segment' => 'vacancy']));

        $response = $this->actingAs($billingOnly)
            ->get(route('admin.billing.index'))
            ->assertOk();

        // Sidebar hides segment links this role cannot view.
        $this->assertStringNotContainsString(route('admin.users.index'), $response->getContent());
        $this->assertStringNotContainsString(route('admin.meeting-requests.index'), $response->getContent());
        $this->assertStringContainsString(route('admin.billing.index', ['segment' => 'vacancy']), $response->getContent());
    }

    public function test_view_and_manage_levels_are_enforced_separately(): void
    {
        $viewer = $this->staffWithSegments([
            'overview' => 'view',
            'users' => 'view',
            'billing' => 'view',
            'refunds' => 'view',
        ]);

        $company = Company::factory()->create();
        $vacancy = Vacancy::factory()->for($company)->published()->create();
        $unlock = VacancyUnlock::factory()->for($vacancy)->for($company)->paid()->create();
        $payment = AppointmentPayment::factory()->paid()->create();
        $target = User::factory()->student()->create();

        $this->actingAs($viewer)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total users');

        $this->actingAs($viewer)
            ->get(route('admin.users.index'))
            ->assertOk();

        $this->actingAs($viewer)
            ->patch(route('admin.users.suspend', $target), ['reason' => 'Test suspension.'])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('admin.billing.void', $unlock))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->patch(route('admin.refunds.refund', $payment))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();
    }

    public function test_view_only_role_manager_cannot_mutate_roles_or_create_staff(): void
    {
        $viewer = $this->staffWithSegments(['role_management' => 'view', 'overview' => 'view']);

        $this->actingAs($viewer)
            ->get(route('admin.role-management.roles.index'))
            ->assertOk()
            ->assertSee('Staff roles')
            ->assertSee('Role Manage')
            ->assertSee('Staff Manage')
            ->assertDontSee('Create staff user');

        $this->actingAs($viewer)
            ->get(route('admin.role-management.staff.index'))
            ->assertOk()
            ->assertSee('Staff users')
            ->assertDontSee('Create staff user');

        $this->actingAs($viewer)
            ->post(route('admin.role-management.roles.store'), [
                'name' => 'Sneaky Role',
                'segments' => ['billing' => 'manage'],
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('admin.role-management.staff.store'), [
                'name' => 'Sneaky Staff',
                'email' => 'sneaky@example.com',
                'password' => 'StaffPassword123!',
                'password_confirmation' => 'StaffPassword123!',
                'staff_role_id' => null,
            ])
            ->assertForbidden();
    }

    public function test_role_manager_with_manage_cannot_grant_full_access_or_change_own_role(): void
    {
        $manager = $this->staffWithSegments(['role_management' => 'manage', 'overview' => 'view']);

        $this->actingAs($manager)
            ->post(route('admin.role-management.roles.store'), [
                'name' => 'Support',
                'segments' => ['meeting_requests' => 'manage'],
            ])
            ->assertRedirect();

        $supportRole = AdminRole::query()->where('slug', 'support')->firstOrFail();

        $this->actingAs($manager)
            ->from(route('admin.role-management.roles.index'))
            ->post(route('admin.role-management.staff.store'), [
                'name' => 'Full Access Staff',
                'email' => 'full@example.com',
                'password' => 'StaffPassword123!',
                'password_confirmation' => 'StaffPassword123!',
                'staff_role_id' => '',
            ])
            ->assertSessionHasErrors('staff_role_id');

        $this->actingAs($manager)
            ->post(route('admin.role-management.staff.store'), [
                'name' => 'Supported Staff',
                'email' => 'supported@example.com',
                'password' => 'StaffPassword123!',
                'password_confirmation' => 'StaffPassword123!',
                'staff_role_id' => $supportRole->id,
            ])
            ->assertRedirect();

        $this->actingAs($manager)
            ->patch(route('admin.role-management.staff.role', $manager), [
                'staff_role_id' => $supportRole->id,
            ])
            ->assertForbidden();
    }

    public function test_role_in_use_cannot_be_deleted_and_staff_assignment_lifecycle(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $roleA = AdminRole::factory()->create(['name' => 'Role Alpha', 'slug' => 'role-alpha']);
        $roleB = AdminRole::factory()->create(['name' => 'Role Beta', 'slug' => 'role-beta']);
        $staff = $this->staffWithSegments(['overview' => 'view'], ['name' => 'Lifecycle Staff']);
        $staff->update(['staff_role_id' => $roleA->id]);

        $this->actingAs($superAdmin)
            ->from(route('admin.role-management.roles.index'))
            ->delete(route('admin.role-management.roles.destroy', $roleA))
            ->assertSessionHasErrors('role');

        $this->actingAs($superAdmin)
            ->patch(route('admin.role-management.staff.role', $staff), ['staff_role_id' => $roleB->id])
            ->assertRedirect();

        $this->assertSame($roleB->id, $staff->fresh()->staff_role_id);

        $this->actingAs($superAdmin)
            ->patch(route('admin.role-management.staff.suspend', $staff))
            ->assertRedirect();

        $this->assertNotNull($staff->fresh()->suspended_at);

        $this->actingAs($superAdmin)
            ->patch(route('admin.role-management.staff.restore', $staff))
            ->assertRedirect();

        $this->assertNull($staff->fresh()->suspended_at);

        $this->actingAs($superAdmin)
            ->patch(route('admin.role-management.staff.role', $superAdmin), ['staff_role_id' => $roleA->id])
            ->assertForbidden();
    }

    public function test_role_requires_at_least_one_segment_grant(): void
    {
        $superAdmin = User::factory()->admin()->create();

        $this->actingAs($superAdmin)
            ->from(route('admin.role-management.roles.index'))
            ->post(route('admin.role-management.roles.store'), [
                'name' => 'Empty Role',
                'segments' => ['billing' => 'none'],
            ])
            ->assertSessionHasErrors('segments');

        $this->assertDatabaseMissing('admin_roles', ['name' => 'Empty Role']);
    }

    public function test_meeting_notifications_only_reach_admins_with_meeting_segment(): void
    {
        Notification::fake();

        $superAdmin = User::factory()->admin()->create();
        $meetingStaff = $this->staffWithSegments(['meeting_requests' => 'manage']);
        $billingStaff = $this->staffWithSegments(['billing' => 'manage']);

        $employer = User::factory()->employer()->create();
        $company = Company::factory()->for($employer)->create(['name' => 'Acme Labs']);
        $vacancy = Vacancy::factory()->for($company)->published()->create(['title' => 'Project Manager']);

        $student = User::factory()->student()->create(['name' => 'Shortlisted Candidate']);
        $profile = StudentProfile::factory()->for($student)->create();
        $vacancy->jobMatches()->create([
            'student_profile_id' => $profile->id,
            'score' => 80,
            'breakdown' => [],
            'calculated_at' => now(),
            'shortlisted_at' => now(),
        ]);

        $this->actingAs($employer)
            ->post(route('employer.vacancies.candidates.meeting', $vacancy))
            ->assertRedirect();

        Notification::assertSentTo($superAdmin, MeetingRequestSubmittedNotification::class);
        Notification::assertSentTo($meetingStaff, MeetingRequestSubmittedNotification::class);
        Notification::assertNotSentTo($billingStaff, MeetingRequestSubmittedNotification::class);
    }

    /**
     * @param  array<string, string>  $segments
     * @param  array<string, mixed>  $userAttributes
     */
    private function staffWithSegments(array $segments, array $userAttributes = []): User
    {
        $role = AdminRole::factory()->create(['segments' => $segments]);

        return User::factory()->admin()->create(array_merge([
            'staff_role_id' => $role->id,
        ], $userAttributes));
    }
}
