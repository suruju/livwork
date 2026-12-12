<x-layouts.auth
    :title="__('Reset password')"
    :heading="__('Choose a new password')"
    :subheading="__('Set a fresh password for your LivWork account.')"
>
    <form method="POST" action="{{ url('/reset-password') }}" class="space-y-5">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-input
            name="email"
            type="email"
            :label="__('Email address')"
            :value="$request->email"
            autocomplete="email"
            required
        />

        <x-input
            name="password"
            type="password"
            :label="__('New password')"
            autocomplete="new-password"
            placeholder="At least 8 characters"
            required
        />

        <x-input
            name="password_confirmation"
            type="password"
            :label="__('Confirm new password')"
            autocomplete="new-password"
            placeholder="Repeat your new password"
            required
        />

        <x-button type="submit" class="w-full">{{ __('Reset password') }}</x-button>
    </form>
</x-layouts.auth>
