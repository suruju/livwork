<x-layouts.auth
    :title="__('Create account')"
    :heading="__('Create your account')"
    :subheading="__('Join as a job seeker, an employer, or a shared residence host.')"
>
    @if (app(\App\Services\Social\GoogleLoginSettings::class)->isConfigured())
        <a href="{{ route('auth.google.redirect') }}" class="mb-6 flex w-full items-center justify-center gap-3 rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-brand-200 hover:bg-panel-strong/60">
            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.5 12.3c0-.9-.1-1.5-.3-2.2H12v4.3h6.5c-.1 1.1-.8 2.7-2.4 3.8l3.7 2.9c2.2-2 3.7-5 3.7-8.8Z" />
                <path fill="#34A853" d="M12 24c3.2 0 5.9-1.1 7.9-2.9l-3.7-2.9c-1 .7-2.4 1.2-4.2 1.2-3.2 0-5.9-2.1-6.8-5L1.3 17.3C3.3 21.3 7.3 24 12 24Z" />
                <path fill="#FBBC05" d="M5.2 14.4a7.2 7.2 0 0 1 0-4.8L1.3 6.7a12 12 0 0 0 0 10.6l3.9-2.9Z" />
                <path fill="#EA4335" d="M12 4.7c1.8 0 3 .8 3.7 1.4l3.3-3.2C17.9 1.1 15.2 0 12 0 7.3 0 3.3 2.7 1.3 6.7l3.9-2.9c.9-2.8 3.6-4.9 6.8-4.9Z" />
            </svg>
            {{ __('Continue with Google') }}
        </a>

        <div class="mb-6 flex items-center gap-4" aria-hidden="true">
            <span class="h-px flex-1 bg-line"></span>
            <span class="text-xs font-medium tracking-wide text-ink-muted uppercase">{{ __('or use email') }}</span>
            <span class="h-px flex-1 bg-line"></span>
        </div>
    @endif

    <form method="POST" action="{{ url('/register') }}" class="space-y-5">
        @csrf

        <x-input
            name="name"
            :label="__('Full name')"
            autocomplete="name"
            placeholder="Alex Morgan"
            required
            autofocus
        />

        <x-input
            name="email"
            type="email"
            :label="__('Email address')"
            autocomplete="email"
            placeholder="you@example.com"
            required
        />

        <x-select
            name="role"
            :label="__('I am joining as')"
            :hint="__('Choose how you will use livwork. Admin accounts are created by the platform team.')"
            required
        >
            @foreach (\App\Enums\UserRole::selfRegistrationOptions() as $role)
                <option value="{{ $role->value }}" @selected(old('role', in_array(request('role'), \App\Enums\UserRole::selfRegistrationValues(), true) ? request('role') : \App\Enums\UserRole::Student->value) === $role->value)>
                    {{ $role->registrationLabel() }}
                </option>
            @endforeach
        </x-select>

        <x-input
            name="password"
            type="password"
            :label="__('Password')"
            autocomplete="new-password"
            placeholder="At least 8 characters"
            required
        />

        <x-input
            name="password_confirmation"
            type="password"
            :label="__('Confirm password')"
            autocomplete="new-password"
            placeholder="Repeat your password"
            required
        />

        <x-button type="submit" class="w-full">{{ __('Create account') }}</x-button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-muted">
        {{ __('Already have an account?') }}
        <a href="{{ route('login') }}" class="font-medium text-brand-700 transition hover:text-brand-800">{{ __('Log in') }}</a>
    </p>
</x-layouts.auth>
