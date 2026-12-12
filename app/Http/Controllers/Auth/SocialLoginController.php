<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\Social\GoogleLoginSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as HttpRedirectResponse;
use Throwable;

class SocialLoginController extends Controller
{
    public function redirect(GoogleLoginSettings $settings): HttpRedirectResponse
    {
        if (! $settings->isConfigured()) {
            return redirect()->route('login')
                ->withErrors(['email' => __('Google login is not configured yet. Please use your email and password.')]);
        }

        $settings->applyToConfig();

        return Socialite::driver('google')->redirect();
    }

    public function callback(GoogleLoginSettings $settings): RedirectResponse
    {
        if (! $settings->isConfigured()) {
            return redirect()->route('login')
                ->withErrors(['email' => __('Google login is not configured yet. Please use your email and password.')]);
        }

        $settings->applyToConfig();

        try {
            $socialUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')
                ->withErrors(['email' => __('Google sign-in was cancelled or failed. Please try again.')]);
        }

        $email = Str::lower(trim((string) $socialUser->getEmail()));

        if ($email === '') {
            return redirect()->route('login')
                ->withErrors(['email' => __('Google did not share an email address. Please use your email and password.')]);
        }

        $account = SocialAccount::query()
            ->where('provider', 'google')
            ->where('provider_id', (string) $socialUser->getId())
            ->with('user')
            ->first();

        if ($account !== null) {
            return $this->loginAs($account->user);
        }

        // New Google accounts only: never silently attach to a password account.
        if (User::query()->where('email', $email)->exists()) {
            return redirect()->route('login')
                ->withErrors(['email' => __('An account with this email already exists. Please log in with your password.')]);
        }

        $user = DB::transaction(function () use ($socialUser, $email): User {
            $user = User::query()->create([
                'name' => filled($socialUser->getName()) ? $socialUser->getName() : Str::before($email, '@'),
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
                'role' => UserRole::Student,
                'email_verified_at' => now(),
                'role_confirmed_at' => null,
            ]);

            $user->socialAccounts()->create([
                'provider' => 'google',
                'provider_id' => (string) $socialUser->getId(),
                'email' => $email,
                'avatar' => $socialUser->getAvatar(),
            ]);

            return $user;
        });

        Auth::login($user, remember: true);

        return redirect()->route('onboarding.role');
    }

    private function loginAs(User $user): RedirectResponse
    {
        if ($user->isSuspended()) {
            return redirect()->route('login')
                ->withErrors(['email' => __('This account has been suspended. Please contact support.')]);
        }

        Auth::login($user, remember: true);

        return redirect()->intended(route($user->dashboardRouteName()));
    }
}
