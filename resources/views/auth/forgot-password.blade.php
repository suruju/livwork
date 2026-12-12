<x-layouts.auth
    :title="__('Forgot password')"
    :heading="__('Reset your password')"
    :subheading="__('Enter your email and we will send a secure reset link.')"
>
    <form method="POST" action="{{ url('/forgot-password') }}" class="space-y-5">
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

        <x-button type="submit" class="w-full">{{ __('Email reset link') }}</x-button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-muted">
        <a href="{{ route('login') }}" class="font-medium text-brand-700 transition hover:text-brand-800">{{ __('Back to login') }}</a>
    </p>
</x-layouts.auth>
