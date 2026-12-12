<x-layouts.admin :title="__('Google Login')" :heading="__('Services — Google Login')">
    <p class="text-sm text-ink-muted">
        {{ __('Admin') }} <span aria-hidden="true">›</span> {{ __('Services') }} <span aria-hidden="true">›</span> <span class="font-medium text-ink">{{ __('Google Login') }}</span>
    </p>

    <x-card :title="__('Google login settings')" :description="__('Jobs seekers sign in with Google first, then choose their account category (job seeker, employer, or shared residence) on the next screen.')">
        <div class="mb-5 flex flex-wrap items-center gap-2">
            @if ($configured)
                <x-badge variant="success">{{ __('Configured') }}</x-badge>
            @else
                <x-badge variant="warning">{{ __('Not configured yet') }}</x-badge>
            @endif
            <span class="text-sm text-ink-muted">{{ __('Add the values from your Google Cloud OAuth web client below. The secret is stored encrypted and never shown back.') }}</span>
        </div>

        <form method="POST" action="{{ route('admin.services.google-login.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                <span>
                    <span class="block text-sm font-medium text-ink">{{ __('Enable Google login') }}</span>
                    <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('When off, the Continue with Google buttons are hidden from login and registration pages.') }}</span>
                </span>
            </label>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    name="client_id"
                    :label="__('Client ID')"
                    :value="old('client_id', $clientId)"
                    placeholder="xxxxxxxx.apps.googleusercontent.com"
                    :hint="__('From Google Cloud Console → APIs & Services → Credentials → your OAuth web client.')"
                    autocomplete="off"
                />

                <div>
                    <x-input
                        name="client_secret"
                        type="password"
                        :label="__('Client secret')"
                        placeholder="{{ $hasClientSecret ? '••••••••••••' : '' }}"
                        :hint="$hasClientSecret ? __('A secret is saved. Leave blank to keep it.') : __('Required when Google login is enabled.')"
                        autocomplete="new-password"
                    />

                    @if ($hasClientSecret)
                        <label class="mt-2 flex items-start gap-2 text-sm text-ink-muted">
                            <input type="checkbox" name="clear_client_secret" value="1" @checked(old('clear_client_secret')) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                            <span>{{ __('Remove the saved secret') }}</span>
                        </label>
                    @endif
                </div>
            </div>

            <x-input
                name="redirect_uri"
                type="url"
                :label="__('Authorized redirect URI')"
                :value="old('redirect_uri', $redirectUri)"
                :hint="__('Paste this exact address into your Google OAuth client. It must match the one used here.')"
                required
            />

            <x-alert type="info">
                {{ __('Google Cloud setup: create/select a project, configure the OAuth consent screen for LivWork, create a Web application client, then add the redirect URI above. For production, also add your live domain URI and publish the consent screen.') }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save Google login settings') }}</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.admin>
