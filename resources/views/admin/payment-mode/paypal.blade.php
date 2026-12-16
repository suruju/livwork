<x-layouts.admin :title="__('PayPal Payment Mode')" :heading="__('Payment mode — PayPal')">
    <p class="text-sm text-ink-muted">
        {{ __('Admin') }} <span aria-hidden="true">›</span> {{ __('Payment mode') }} <span aria-hidden="true">›</span> <span class="font-medium text-ink">{{ __('PayPal') }}</span>
    </p>

    <x-card :title="__('PayPal payment settings')" :description="__('Configure the PayPal credentials used by appointment deposits, protected reservations, and candidate unlocks.')">
        <div class="mb-5 flex flex-wrap items-center gap-2">
            @if ($configured)
                <x-badge variant="success">{{ __('Configured') }}</x-badge>
            @else
                <x-badge variant="warning">{{ __('Not configured yet') }}</x-badge>
            @endif
            <span class="text-sm text-ink-muted">{{ __('The client secret is stored encrypted and never shown back.') }}</span>
        </div>

        <form method="POST" action="{{ route('admin.payment-mode.paypal.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-select
                    name="mode"
                    :label="__('Payment mode')"
                    :hint="__('Sandbox uses test accounts; live charges real customers.')"
                >
                    <option value="sandbox" @selected(old('mode', $mode) === 'sandbox')>{{ __('Sandbox') }}</option>
                    <option value="live" @selected(old('mode', $mode) === 'live')>{{ __('Live') }}</option>
                </x-select>

                <div>
                    <input type="hidden" name="allow_demo" value="0">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                        <input type="checkbox" name="allow_demo" value="1" @checked(old('allow_demo', $allowDemo)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                        <span>
                            <span class="block text-sm font-medium text-ink">{{ __('Allow demo payments') }}</span>
                            <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('Only enable this for testing. Demo payments have no real money movement.') }}</span>
                        </span>
                    </label>
                </div>
            </div>

            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $enabled)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                <span>
                    <span class="block text-sm font-medium text-ink">{{ __('Enable PayPal') }}</span>
                    <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('When off, PayPal is unavailable even when credentials are saved.') }}</span>
                </span>
            </label>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    name="client_id"
                    :label="__('Client ID')"
                    :value="old('client_id', $clientId)"
                    :hint="__('From your PayPal developer dashboard application.')"
                    autocomplete="off"
                />

                <div>
                    <x-input
                        name="client_secret"
                        type="password"
                        :label="__('Client secret')"
                        placeholder="{{ $hasClientSecret ? '••••••••••••' : '' }}"
                        :hint="$hasClientSecret ? __('A secret is saved. Leave blank to keep it.') : __('Required when PayPal is enabled.')"
                        autocomplete="new-password"
                    />

                    @if ($hasClientSecret)
                        <label class="mt-2 flex items-start gap-2 text-sm text-ink-muted">
                            <input type="checkbox" name="clear_secret" value="1" @checked(old('clear_secret')) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                            <span>{{ __('Remove the saved client secret') }}</span>
                        </label>
                    @endif
                </div>

                <x-input
                    name="base_url"
                    type="url"
                    :label="__('API base URL')"
                    :value="old('base_url', $baseUrl)"
                    :hint="__('Sandbox: https://api-m.sandbox.paypal.com · Live: https://api-m.paypal.com')"
                    required
                />

                <x-input
                    name="webhook_id"
                    :label="__('Webhook ID')"
                    :value="old('webhook_id', $webhookId)"
                    :hint="__('PayPal webhooks are verified against this ID before completing payments.')"
                    autocomplete="off"
                />
            </div>

            <x-alert type="info">
                {{ __('Create a PayPal developer app, copy its client ID and secret above, then add this site domain to the app’s allowed return URLs. Configure the webhook with PAYMENT.CAPTURE.COMPLETED for reliable completion.') }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save PayPal payment settings') }}</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.admin>
