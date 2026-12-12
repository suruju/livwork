<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[DataProvider('dashboardRoutes')]
    public function test_home_redirects_users_to_their_role_dashboard(UserRole $role, string $routeName): void
    {
        $user = User::factory()->create(['role' => $role]);

        $response = $this->actingAs($user)->get('/home');

        $response->assertRedirect(route($routeName));
    }

    public function test_guest_is_redirected_to_login_from_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Platform overview');
    }

    public function test_student_cannot_access_admin_dashboard(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_employer_can_access_employer_dashboard(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('employer.dashboard'))
            ->assertOk()
            ->assertSee('Hire motivated international talent');
    }

    public function test_student_can_access_student_dashboard(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Your landing plan starts here');
    }

    public function test_verified_host_can_access_host_dashboard(): void
    {
        $host = User::factory()->student()->verifiedHost()->create();

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertOk()
            ->assertSee('Welcome students into a safe landing');
    }

    public function test_shared_residence_user_redirects_to_host_dashboard(): void
    {
        $host = User::factory()->host()->create();

        $this->actingAs($host)
            ->get('/home')
            ->assertRedirect(route('host.dashboard'));
    }

    public function test_unverified_host_cannot_access_host_dashboard(): void
    {
        $host = User::factory()->student()->unverifiedHost()->create();

        $this->actingAs($host)
            ->get(route('host.dashboard'))
            ->assertForbidden();
    }

    /**
     * @return array<string, array{UserRole, string}>
     */
    public static function dashboardRoutes(): array
    {
        return [
            'admin' => [UserRole::Admin, 'admin.dashboard'],
            'employer' => [UserRole::Employer, 'employer.dashboard'],
            'student' => [UserRole::Student, 'student.dashboard'],
        ];
    }
}
