<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('LivWork')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_login_is_throttled_after_repeated_failed_attempts(): void
    {
        $user = User::factory()->student()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        // Even the correct password is refused once the limit is hit.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertStatus(429);

        $this->assertGuest();
    }

    public function test_password_reset_requests_are_throttled(): void
    {
        Notification::fake();

        $user = User::factory()->student()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/forgot-password', ['email' => $user->email]);
        }

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertStatus(429);
    }

    public function test_registration_rejects_weak_passwords(): void
    {
        $this->post('/register', [
            'name' => 'Weak Password',
            'email' => 'weak-password@example.com',
            'role' => UserRole::Student->value,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('Job Seeker')
            ->assertSee('Employer')
            ->assertSee('Shared Residence');
    }

    public function test_password_reset_screen_can_be_rendered(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset your password');
    }

    public function test_login_redirects_to_home(): void
    {
        $user = User::factory()->student()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_credentials_do_not_authenticate(): void
    {
        $user = User::factory()->student()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[DataProvider('selfRegistrationRoles')]
    public function test_registration_creates_requested_role(UserRole $role): void
    {
        $response = $this->post('/register', [
            'name' => 'New Student',
            'email' => 'new-user@example.com',
            'role' => $role->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'new-user@example.com')->firstOrFail();

        $this->assertSame($role, $user->role);
    }

    public function test_shared_residence_registration_creates_a_verified_host(): void
    {
        $this->post('/register', [
            'name' => 'New Host',
            'email' => 'new-host@example.com',
            'role' => UserRole::Host->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect('/home');

        $user = User::query()->where('email', 'new-host@example.com')->firstOrFail();

        $this->assertSame(UserRole::Host, $user->role);
        $this->assertTrue($user->is_host);
        $this->assertNotNull($user->host_verified_at);
        $this->assertTrue($user->isVerifiedHost());
    }

    public function test_registration_rejects_admin_role(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'New Admin',
            'email' => 'new-admin@example.com',
            'role' => UserRole::Admin->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('role');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'new-admin@example.com']);
    }

    /**
     * @return array<string, array{UserRole}>
     */
    public static function selfRegistrationRoles(): array
    {
        return [
            'student' => [UserRole::Student],
            'employer' => [UserRole::Employer],
        ];
    }
}
