<x-layouts.auth
    :title="__('Confirm password')"
    :heading="__('Confirm your password')"
    :subheading="__('This extra step keeps your account secure.')"
>
    <form method="POST" action="{{ url('/user/confirm-password') }}" class="space-y-5">
        @csrf

        <x-input
            name="password"
            type="password"
            :label="__('Password')"
            autocomplete="current-password"
            placeholder="••••••••"
            required
            autofocus
        />

        <x-button type="submit" class="w-full">{{ __('Confirm password') }}</x-button>
    </form>
</x-layouts.auth>
