<x-layouts.app :title="__('Account settings')">
    <div class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
        <header>
            <x-badge variant="brand">{{ __('Account') }}</x-badge>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Account settings') }}</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Manage your sign-in details. Password changes apply to every LivWork account category.') }}</p>
        </header>

        <div class="mt-8 space-y-6">
            <x-card :title="__('Account details')" :description="__('Your identity and sign-in method on LivWork.')">
                <dl class="space-y-4 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-ink-muted">{{ __('Name') }}</dt>
                        <dd class="font-medium text-ink">{{ $user->name }}</dd>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-ink-muted">{{ __('Email') }}</dt>
                        <dd class="truncate font-medium text-ink">{{ $user->email }}</dd>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-ink-muted">{{ __('Role') }}</dt>
                        <dd><x-badge variant="brand">{{ $user->role?->label() ?? __('Member') }}</x-badge></dd>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-ink-muted">{{ __('Sign-in method') }}</dt>
                        <dd>
                            @if ($isGoogleAccount)
                                <x-badge variant="neutral">{{ __('Google sign-in') }}</x-badge>
                            @else
                                <x-badge variant="success">{{ __('Password') }}</x-badge>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-card>

            @if ($isGoogleAccount)
                <x-card :title="__('Password')" :description="__('Google accounts do not use a LivWork password.')">
                    <x-alert type="info">
                        {{ __('You created this account with Google, so you sign in with Google and there is no LivWork password to change. To change your password, update it in your Google Account.') }}
                    </x-alert>
                </x-card>
            @else
                <x-card :title="__('Change password')" :description="__('Enter your current password, then choose a new one. You will stay signed in on this device.')">
                    <form method="POST" action="{{ route('user-password.update') }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <x-input name="current_password" type="password" :label="__('Current password')" autocomplete="current-password" required />
                        <x-input name="password" type="password" :label="__('New password')" autocomplete="new-password" :hint="__('At least 12 characters with upper and lower case letters, a number, and a symbol.')" required />
                        <x-input name="password_confirmation" type="password" :label="__('Confirm new password')" autocomplete="new-password" required />

                        <div class="flex items-center gap-3">
                            <x-button type="submit">{{ __('Update password') }}</x-button>
                            <p class="text-xs text-ink-muted">{{ __('Forgot your current password? Sign out and use “Forgot password” on the log in page.') }}</p>
                        </div>
                    </form>
                </x-card>
            @endif
        </div>
    </div>
</x-layouts.app>
