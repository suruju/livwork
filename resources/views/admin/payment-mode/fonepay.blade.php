<x-layouts.admin :title="__('Fonepay Payment Mode')" :heading="__('Payment mode — Fonepay')">
    <p class="text-sm text-ink-muted">
        {{ __('Admin') }} <span aria-hidden="true">›</span> {{ __('Payment mode') }} <span aria-hidden="true">›</span> <span class="font-medium text-ink">{{ __('Fonepay') }}</span>
    </p>

    <x-card :title="__('Fonepay payment settings')" :description="__('Configure the Fonepay merchant credentials used by appointment deposits, protected reservations, and candidate unlocks.')">
        <div class="mb-5 flex flex-wrap items-center gap-2">
            @if ($configured)
                <x-badge variant="success">{{ __('Configured') }}</x-badge>
            @else
                <x-badge variant="warning">{{ __('Not configured yet') }}</x-badge>
            @endif
            <span class="text-sm text-ink-muted">{{ __('The secret key is stored encrypted and never shown back.') }}</span>
        </div>

        <form method="POST" action="{{ route('admin.payment-mode.fonepay.update') }}" class="space-y-5">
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
                    <span class="block text-sm font-medium text-ink">{{ __('Enable Fonepay') }}</span>
                    <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('When off, Fonepay is unavailable even when credentials are saved.') }}</span>
                </span>
            </label>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    name="merchant_id"
                    :label="__('Merchant ID')"
                    :value="old('merchant_id', $merchantId)"
                    :hint="__('Your Fonepay merchant/PID value.')"
                    autocomplete="off"
                />

                <div>
                    <x-input
                        name="secret_key"
                        type="password"
                        :label="__('Secret key')"
                        placeholder="{{ $hasSecretKey ? '••••••••••••' : '' }}"
                        :hint="$hasSecretKey ? __('A secret key is saved. Leave blank to keep it.') : __('Required when Fonepay is enabled.')"
                        autocomplete="new-password"
                    />

                    @if ($hasSecretKey)
                        <label class="mt-2 flex items-start gap-2 text-sm text-ink-muted">
                            <input type="checkbox" name="clear_secret" value="1" @checked(old('clear_secret')) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                            <span>{{ __('Remove the saved secret key') }}</span>
                        </label>
                    @endif
                </div>

                <x-input
                    name="gateway_url"
                    type="url"
                    :label="__('Gateway URL')"
                    :value="old('gateway_url', $gatewayUrl)"
                    :hint="__('The Fonepay checkout endpoint used to start a payment.')"
                    required
                />

                <x-input
                    name="inquiry_url"
                    type="url"
                    :label="__('Inquiry URL')"
                    :value="old('inquiry_url', $inquiryUrl)"
                    :hint="__('Required when enabled: browser returns are confirmed through this server-to-server endpoint.')"
                    autocomplete="off"
                />
            </div>

            <x-alert type="info">
                {{ __('Add the exact return URL shown on your reservation/invoice pages to your Fonepay merchant configuration, then confirm that the inquiry endpoint accepts the merchant ID and PRN.') }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save Fonepay payment settings') }}</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.admin>
