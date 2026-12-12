<x-layouts.auth
    :title="__('Log in')"
    :heading="__('Welcome back')"
    :subheading="__('Sign in to continue building your landing plan.')"
>
    <form method="POST" action="{{ url('/login') }}" class="space-y-5">
        @csrf

        <x-input
            name="email"
            type="email"
            :label="__('Email address')"
            autocomplete="email"
            placeholder="you@example.com"
            required
            autofocus
        />

        <x-input
            name="password"
            type="password"
            :label="__('Password')"
            autocomplete="current-password"
            placeholder="••••••••"
            required
        />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="inline-flex items-center gap-2 text-sm text-ink-muted">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    @checked(old('remember'))
                    class="h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500 focus:ring-offset-canvas"
                >
                {{ __('Remember me') }}
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand-700 transition hover:text-brand-800">
                    {{ __('Forgot password?') }}
                </a>
            @endif
        </div>

        <x-button type="submit" class="w-full">{{ __('Log in') }}</x-button>
    </form>

    @if (app(\App\Services\Social\GoogleLoginSettings::class)->isConfigured())
        <div class="my-6 flex items-center gap-4" aria-hidden="true">
            <span class="h-px flex-1 bg-line"></span>
            <span class="text-xs font-medium tracking-wide text-ink-muted uppercase">{{ __('or') }}</span>
            <span class="h-px flex-1 bg-line"></span>
        </div>

        <a href="{{ route('auth.google.redirect') }}" class="flex w-full items-center justify-center gap-3 rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-brand-200 hover:bg-panel-strong/60">
            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.5 12.3c0-.9-.1-1.5-.3-2.2H12v4.3h6.5c-.1 1.1-.8 2.7-2.4 3.8l3.7 2.9c2.2-2 3.7-5 3.7-8.8Z" />
                <path fill="#34A853" d="M12 24c3.2 0 5.9-1.1 7.9-2.9l-3.7-2.9c-1 .7-2.4 1.2-4.2 1.2-3.2 0-5.9-2.1-6.8-5L1.3 17.3C3.3 21.3 7.3 24 12 24Z" />
                <path fill="#FBBC05" d="M5.2 14.4a7.2 7.2 0 0 1 0-4.8L1.3 6.7a12 12 0 0 0 0 10.6l3.9-2.9Z" />
                <path fill="#EA4335" d="M12 4.7c1.8 0 3 .8 3.7 1.4l3.3-3.2C17.9 1.1 15.2 0 12 0 7.3 0 3.3 2.7 1.3 6.7l3.9 2.9c.9-2.8 3.6-4.9 6.8-4.9Z" />
            </svg>
            {{ __('Continue with Google') }}
        </a>
    @endif

    <p class="mt-6 text-center text-sm text-ink-muted">
        {{ __('New to LivWork?') }}
        <a href="{{ route('register') }}" class="font-medium text-brand-700 transition hover:text-brand-800">{{ __('Create an account') }}</a>
    </p>
</x-layouts.auth>
