<x-layouts.auth
    :title="__('Verify email')"
    :heading="__('Verify your email address')"
    :subheading="__('We sent a verification link to your email address. Click the link to confirm it is really yours, then you can use LivWork.')"
>
    @if (session('status') === 'verification-link-sent')
        <x-alert type="success" class="mb-5">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </x-alert>
    @endif

    <p class="text-sm text-ink-muted">
        {{ __('Verifying:') }}
        <span class="font-medium text-ink">{{ auth()->user()?->email }}</span>
    </p>

    <form method="POST" action="{{ route('verification.send') }}" class="mt-6 space-y-5">
        @csrf

        <x-button type="submit" class="w-full">{{ __('Resend verification email') }}</x-button>
    </form>

    <form method="POST" action="{{ url('/logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="w-full text-center text-sm font-medium text-brand-700 transition hover:text-brand-800">
            {{ __('Log out') }}
        </button>
    </form>
</x-layouts.auth>
