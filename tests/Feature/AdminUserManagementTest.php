<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\HostProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_admin_can_browse_and_filter_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $alice = User::factory()->student()->create(['name' => 'Alice Student']);
        $bob = User::factory()->employer()->create(['name' => 'Bob Employer']);
        $carol = User::factory()->host()->create(['name' => 'Carol Host']);
        $dave = User::factory()->student()->create([
            'name' => 'Dave Suspended',
            'suspended_at' => now(),
            'suspension_reason' => 'Policy violation',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('User management')
            ->assertSee($alice->name)
            ->assertSee($bob->name)
            ->assertSee($carol->name)
            ->assertSee($dave->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Alice']))
            ->assertOk()
            ->assertSee($alice->name)
            ->assertDontSee($bob->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => UserRole::Employer->value]))
            ->assertOk()
            ->assertSee($bob->name)
            ->assertDontSee($alice->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['status' => 'suspended']))
            ->assertOk()
            ->assertSee($dave->name)
            ->assertDontSee($alice->name);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['host' => 'unverified']))
            ->assertOk()
            ->assertDontSee($carol->name);
    }

    public function test_non_admin_cannot_manage_accounts(): void
    {
        $student = User::factory()->student()->create();
        $target = User::factory()->student()->create();
        $host = User::factory()->host()->create();

        $this->actingAs($student)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.users.show', $target))
            ->assertForbidden();

        $this->actingAs($student)
            ->patch(route('admin.users.suspend', $target), ['reason' => 'Test'])
            ->assertForbidden();

        $this->actingAs($student)
            ->patch(route('admin.users.restore', $target))
            ->assertForbidden();

        $this->actingAs($student)
            ->patch(route('admin.users.host.verify', $host))
            ->assertForbidden();
    }

    public function test_admin_can_view_role_specific_account_summaries(): void
    {
        $admin = User::factory()->admin()->create();

        $student = User::factory()->student()->create();
        StudentProfile::factory()->complete()->create([
            'user_id' => $student->id,
            'headline' => 'Aspiring product engineer',
            'resume_path' => 'student-resumes/secret.pdf',
        ]);

        $employer = User::factory()->employer()->create();
        Company::factory()->create([
            'user_id' => $employer->id,
            'name' => 'Northwind Labs',
            'industry' => 'Technology',
        ]);

        $host = User::factory()->host()->create();
        HostProfile::factory()->create([
            'user_id' => $host->id,
            'bio' => 'Quiet room near the university campus.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $student))
            ->assertOk()
            ->assertSee('Aspiring product engineer')
            ->assertSee('Resume uploaded')
            ->assertDontSee('secret.pdf');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $employer))
            ->assertOk()
            ->assertSee('Northwind Labs')
            ->assertSee('Technology');

        $this->actingAs($admin)
            ->get(route('admin.users.show', $host))
            ->assertOk()
            ->assertSee('Quiet room near the university campus.')
            ->assertSee('Verified shared residence');
    }

    public function test_admin_can_suspend_and_restore_an_account(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.show', $student))
            ->patch(route('admin.users.suspend', $student), [
                'reason' => 'Repeated spam reports',
            ])
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('status', 'Account suspended.');

        $student->refresh();

        $this->assertTrue($student->isSuspended());
        $this->assertSame('Repeated spam reports', $student->suspension_reason);

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'suspension_reason' => 'Repeated spam reports',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users.show', $student))
            ->patch(route('admin.users.restore', $student))
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('status', 'Account restored.');

        $student->refresh();

        $this->assertFalse($student->isSuspended());
        $this->assertNull($student->suspended_at);
        $this->assertNull($student->suspension_reason);
    }

    public function test_admin_cannot_suspend_themselves_or_another_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $admin), ['reason' => 'Mistake'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $otherAdmin), ['reason' => 'Mistake'])
            ->assertForbidden();

        $this->assertFalse($admin->refresh()->isSuspended());
        $this->assertFalse($otherAdmin->refresh()->isSuspended());
    }

    public function test_suspension_requires_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->from(route('admin.users.show', $student))
            ->patch(route('admin.users.suspend', $student), ['reason' => ''])
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHasErrors('reason');

        $this->assertFalse($student->refresh()->isSuspended());
    }

    public function test_suspended_user_is_logged_out_of_authenticated_areas(): void
    {
        $student = User::factory()->student()->create([
            'suspended_at' => now(),
            'suspension_reason' => 'Policy violation',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $student = User::factory()->student()->create([
            'suspended_at' => now(),
            'suspension_reason' => 'Policy violation',
        ]);

        $this->post('/login', [
            'email' => $student->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_verify_and_unverify_a_shared_residence(): void
    {
        $admin = User::factory()->admin()->create();
        $host = User::factory()->host()->unverifiedHost()->create();

        $this->assertFalse($host->isVerifiedHost());

        $this->actingAs($admin)
            ->from(route('admin.users.show', $host))
            ->patch(route('admin.users.host.verify', $host))
            ->assertRedirect(route('admin.users.show', $host))
            ->assertSessionHas('status', 'Shared residence verified.');

        $host->refresh();

        $this->assertTrue($host->is_host);
        $this->assertNotNull($host->host_verified_at);
        $this->assertTrue($host->isVerifiedHost());

        $this->actingAs($admin)
            ->from(route('admin.users.show', $host))
            ->patch(route('admin.users.host.unverify', $host))
            ->assertRedirect(route('admin.users.show', $host))
            ->assertSessionHas('status', 'Shared residence verification removed.');

        $host->refresh();

        $this->assertTrue($host->is_host);
        $this->assertNull($host->host_verified_at);
        $this->assertFalse($host->isVerifiedHost());
    }

    public function test_shared_residence_verification_requires_a_host_role(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.host.verify', $student))
            ->assertStatus(422);

        $this->assertNull($student->refresh()->host_verified_at);
    }

    public function test_admin_cannot_manage_shared_residence_access_for_another_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.host.verify', $otherAdmin))
            ->assertForbidden();

        $this->assertNull($otherAdmin->refresh()->host_verified_at);
    }
}
