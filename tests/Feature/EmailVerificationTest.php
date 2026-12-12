<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registration_sends_verification_email_and_blocks_system_access_until_verified(): void
    {
        Notification::fake();

        $this->registerUser('pending-verify@example.com');

        $user = User::query()->where('email', 'pending-verify@example.com')->firstOrFail();

        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        // Authenticated, but every protected page bounces to the notice.
        $this->get('/home')->assertRedirect(route('verification.notice'));
        $this->get(route('student.dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verify your email address')
            ->assertSee('pending-verify@example.com');
    }

    public function test_unverified_user_can_login_but_cannot_reach_the_dashboard(): void
    {
        $user = User::factory()->student()->unverified()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/home');

        $this->assertAuthenticatedAs($user);
        $this->get(route('student.dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_clicking_the_verification_link_verifies_the_email_and_unlocks_access(): void
    {
        $user = User::factory()->student()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(),
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect('/home?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertOk();
    }

    public function test_verification_email_can_be_resent_from_the_notice_page(): void
    {
        Notification::fake();

        $user = User::factory()->student()->unverified()->create();

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    #[DataProvider('disposableEmails')]
    public function test_registration_rejects_disposable_email_addresses(string $email): void
    {
        Notification::fake();

        $this->from('/register')->post('/register', [
            'name' => 'Temp Mail',
            'email' => $email,
            'role' => UserRole::Student->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_registration_allows_permanent_email_addresses(): void
    {
        Notification::fake();

        $this->registerUser('real.person@gmail.com');

        $this->assertDatabaseHas('users', ['email' => 'real.person@gmail.com']);
    }

    public function test_changing_email_to_a_disposable_address_is_rejected(): void
    {
        $user = User::factory()->student()->create();

        $this->actingAs($user)
            ->from('/user/profile-information')
            ->put('/user/profile-information', [
                'name' => $user->name,
                'email' => 'throwaway@mailinator.com',
            ])
            ->assertSessionHasErrorsIn('updateProfileInformation', 'email');

        $this->assertSame($user->email, $user->fresh()->email);
    }

    public function test_changing_email_requires_reverification(): void
    {
        Notification::fake();

        $user = User::factory()->student()->create();

        $this->actingAs($user)
            ->put('/user/profile-information', [
                'name' => $user->name,
                'email' => 'new.address@example.com',
            ]);

        $user->refresh();
        $this->assertSame('new.address@example.com', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get(route('student.dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_existing_accounts_are_treated_as_verified_by_migration(): void
    {
        $user = User::factory()->student()->unverified()->create();

        $migration = require database_path('migrations/2026_12_11_032119_mark_existing_users_email_verified.php');
        $migration->up();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function disposableEmails(): array
    {
        return [
            'mailinator' => ['someone@mailinator.com'],
            'mailinator subdomain' => ['someone@sub.mailinator.com'],
            'mailinator uppercase' => ['someone@MAILINATOR.COM'],
            'guerrillamail' => ['someone@guerrillamail.com'],
            '10minutemail' => ['someone@10minutemail.com'],
            'yopmail' => ['someone@yopmail.com'],
            'tempmail' => ['someone@tempmail.io'],
            'throwaway' => ['someone@throwaway.email'],
        ];
    }

    private function registerUser(string $email): void
    {
        $this->post('/register', [
            'name' => 'New User',
            'email' => $email,
            'role' => UserRole::Student->value,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect('/home');
    }
}
