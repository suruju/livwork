<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_password_accounts_in_every_category_can_view_account_settings_and_change_password(): void
    {
        $factories = [
            'student' => User::factory()->student(),
            'employer' => User::factory()->employer(),
            'host' => User::factory()->host(),
            'admin' => User::factory()->admin(),
        ];

        foreach ($factories as $category => $factory) {
            $user = $factory->create(['password' => 'password']);

            $this->actingAs($user)
                ->get(route('account.settings'))
                ->assertOk()
                ->assertSee('Account settings')
                ->assertSee('Current password')
                ->assertSee('Update password')
                ->assertSee('Account settings', false);

            $this->actingAs($user)
                ->from(route('account.settings'))
                ->put(route('user-password.update'), [
                    'current_password' => 'password',
                    'password' => 'NewPassword123!',
                    'password_confirmation' => 'NewPassword123!',
                ])
                ->assertRedirect(route('account.settings'))
                ->assertSessionHas('status', 'Your password has been updated.');

            $this->assertTrue(
                Hash::check('NewPassword123!', $user->fresh()->password),
                "Password was not updated for {$category}.",
            );
        }
    }

    public function test_changed_password_can_be_used_to_sign_in(): void
    {
        $user = User::factory()->student()->create([
            'email' => 'settings-login@example.com',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('account.settings'));

        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', [
            'email' => 'settings-login@example.com',
            'password' => 'NewPassword123!',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_change_rejects_wrong_current_weak_and_mismatched_passwords(): void
    {
        $user = User::factory()->student()->create(['password' => 'password']);

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->put(route('user-password.update'), [
                'current_password' => 'not-the-password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'weak',
                'password_confirmation' => 'weak',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'Different123!',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_google_accounts_see_google_explanation_and_cannot_change_password(): void
    {
        $user = User::factory()->student()->create(['password' => 'password']);
        $user->socialAccounts()->create([
            'provider' => 'google',
            'provider_id' => 'google-123',
            'email' => $user->email,
        ]);

        $this->actingAs($user)
            ->get(route('account.settings'))
            ->assertOk()
            ->assertSee('Google sign-in')
            ->assertSee('no LivWork password to change')
            ->assertDontSee('Current password');

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_guests_cannot_view_account_settings(): void
    {
        $this->get(route('account.settings'))
            ->assertRedirect('/login');
    }
}
