<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PlatformSetting;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Social\GoogleLoginSettings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_google_button_is_hidden_until_configured(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Continue with Google');
    }

    public function test_google_button_shows_when_configured(): void
    {
        $this->configureGoogle();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Continue with Google');
    }

    public function test_new_google_user_is_created_and_sent_to_role_onboarding(): void
    {
        $this->configureGoogle();
        $this->fakeGoogleUser('google-1', 'New Person', 'new.person@example.com');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('onboarding.role'));

        $user = User::query()->where('email', 'new.person@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertNull($user->role_confirmed_at);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('social_accounts', [
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_id' => 'google-1',
            'email' => 'new.person@example.com',
        ]);

        // Unconfirmed users cannot reach dashboards.
        $this->get(route('student.dashboard'))
            ->assertRedirect(route('onboarding.role'));

        $this->actingAs($user)
            ->put(route('onboarding.role.update'), ['role' => 'employer'])
            ->assertRedirect(route('employer.dashboard'));

        $user->refresh();
        $this->assertSame(UserRole::Employer, $user->role);
        $this->assertNotNull($user->role_confirmed_at);
    }

    public function test_onboarding_host_selection_creates_a_verified_host(): void
    {
        $user = User::factory()->student()->create(['role_confirmed_at' => null]);

        $this->actingAs($user)
            ->put(route('onboarding.role.update'), ['role' => 'host'])
            ->assertRedirect(route('host.dashboard'));

        $user->refresh();
        $this->assertSame(UserRole::Host, $user->role);
        $this->assertTrue($user->is_host);
        $this->assertNotNull($user->host_verified_at);
        $this->assertTrue($user->isVerifiedHost());
    }

    public function test_returning_google_user_logs_in_directly(): void
    {
        $this->configureGoogle();
        $user = User::factory()->student()->create();
        SocialAccount::factory()->for($user)->create([
            'provider' => 'google',
            'provider_id' => 'google-returning',
            'email' => $user->email,
        ]);

        $this->fakeGoogleUser('google-returning', $user->name, $user->email);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_google_email_matching_a_password_account_is_blocked(): void
    {
        $this->configureGoogle();
        User::factory()->student()->create(['email' => 'taken@example.com']);

        $this->fakeGoogleUser('google-taken', 'Taken Person', 'taken@example.com');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_suspended_google_user_cannot_log_in(): void
    {
        $this->configureGoogle();
        $user = User::factory()->student()->create(['suspended_at' => now()]);
        SocialAccount::factory()->for($user)->create([
            'provider' => 'google',
            'provider_id' => 'google-suspended',
            'email' => $user->email,
        ]);

        $this->fakeGoogleUser('google-suspended', $user->name, $user->email);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_save_google_login_settings_with_encrypted_secret(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.services.google-login.edit'))
            ->put(route('admin.services.google-login.update'), [
                'enabled' => '1',
                'client_id' => 'google-client-id',
                'client_secret' => 'super-secret-value',
                'redirect_uri' => 'http://localhost:8000/auth/google/callback',
            ])
            ->assertRedirect(route('admin.services.google-login.edit'))
            ->assertSessionHas('status', 'Google login settings updated.');

        $this->assertDatabaseHas('platform_settings', [
            'name' => 'services.google_login.client_id',
            'value' => 'google-client-id',
        ]);

        $storedSecret = PlatformSetting::valueFor('services.google_login.client_secret');
        $this->assertNotNull($storedSecret);
        $this->assertStringNotContainsString('super-secret-value', (string) $storedSecret);
        $this->assertSame('super-secret-value', app(GoogleLoginSettings::class)->clientSecret());

        $this->actingAs($admin)
            ->get(route('admin.services.google-login.edit'))
            ->assertOk()
            ->assertSee('Configured');
    }

    public function test_non_admin_cannot_access_google_login_settings(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('admin.services.google-login.edit'))
            ->assertForbidden();
    }

    private function configureGoogle(): void
    {
        app(GoogleLoginSettings::class)->update(true, 'google-client-id', 'google-client-secret', null);
    }

    private function fakeGoogleUser(string $id, string $name, string $email): void
    {
        $socialUser = Mockery::mock(SocialiteUser::class);
        $socialUser->shouldReceive('getId')->andReturn($id);
        $socialUser->shouldReceive('getName')->andReturn($name);
        $socialUser->shouldReceive('getEmail')->andReturn($email);
        $socialUser->shouldReceive('getAvatar')->andReturn('https://example.com/avatar.png');
        $socialUser->shouldReceive('getNickname')->andReturn(null);

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($socialUser);
        $driver->shouldReceive('redirect')->andReturn(redirect()->away('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')->with('google')->andReturn($driver);
    }
}
