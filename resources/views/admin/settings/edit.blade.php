<x-layouts.admin :title="__('Settings')" :heading="__('Platform settings')">
    <x-card :title="__('Candidate unlock pricing')" :description="__('Set the price employers pay to unlock the full candidate list for one vacancy.')">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    name="price"
                    type="number"
                    step="0.01"
                    min="0.01"
                    :label="__('Unlock price')"
                    :value="number_format($priceMinor / 100, 2, '.', '')"
                    :hint="__('New unlocks use this price. Existing unlocks keep their recorded amount.')"
                    required
                />

                <x-select name="currency" :label="__('Currency')" required>
                    @foreach ($currencies as $code => $symbol)
                        <option value="{{ $code }}" @selected(old('currency', $currency) === $code)>
                            {{ $code }} ({{ $symbol }})
                        </option>
                    @endforeach
                </x-select>
            </div>

            <x-alert type="info">
                {{ __('Employers pay this once per vacancy to view all qualified candidates and applicant records. Payments are mocked for now, so no real card is charged.') }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save pricing') }}</x-button>
                <p class="text-sm text-ink-muted">{{ __('Current price: :price', ['price' => $priceMinor === 0 ? '—' : number_format($priceMinor / 100, 2)]) }}</p>
            </div>
        </form>
    </x-card>

    <x-card :title="__('Free candidate previews')" :description="__('Control how many qualified candidates employers can view before paying to unlock a vacancy.')">
        <form method="POST" action="{{ route('admin.settings.free-preview.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    name="free_preview_limit"
                    type="number"
                    step="1"
                    min="0"
                    max="{{ $maxFreePreviewLimit }}"
                    :label="__('Free preview candidates')"
                    :value="old('free_preview_limit', $freePreviewLimit)"
                    :hint="__('Qualified candidates shown for free per vacancy. Set 0 to lock all.')"
                    required
                />

                <div class="rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                    <p class="text-sm text-ink-muted">{{ __('Currently allowed') }}</p>
                    <p class="mt-1 text-3xl font-semibold tracking-tight text-ink">{{ $freePreviewLimit }}</p>
                    <p class="mt-2 text-xs text-ink-muted">{{ trans_choice(':count qualified candidate|:count qualified candidates', $freePreviewLimit) }}</p>
                </div>
            </div>

            <x-alert type="info">
                {{ __('This applies to every vacancy. Lowering the limit hides any extra previews on the next visit; raising it adds previews without changing ones already shown. Qualified candidates have a match score of :threshold or higher.', ['threshold' => $threshold]) }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save free preview limit') }}</x-button>
                <p class="text-sm text-ink-muted">{{ __('Maximum: :max', ['max' => $maxFreePreviewLimit]) }}</p>
            </div>
        </form>
    </x-card>

    <x-card :title="__('Free applicant previews')" :description="__('Control how many applicants employers can view for free before paying to unlock a vacancy.')">
        <form method="POST" action="{{ route('admin.settings.applicant-free-preview.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    name="free_preview_limit"
                    type="number"
                    step="1"
                    min="0"
                    max="{{ $maxFreePreviewLimit }}"
                    :label="__('Free preview applicants')"
                    :value="old('free_preview_limit', $applicantFreePreviewLimit)"
                    :hint="__('Applicants shown for free per vacancy. Set 0 to lock all. Preview applicants can be viewed and shortlisted, but status changes and resume downloads still require unlocking.')"
                    required
                />

                <div class="rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                    <p class="text-sm text-ink-muted">{{ __('Currently allowed') }}</p>
                    <p class="mt-1 text-3xl font-semibold tracking-tight text-ink">{{ $applicantFreePreviewLimit }}</p>
                    <p class="mt-2 text-xs text-ink-muted">{{ trans_choice(':count applicant|:count applicants', $applicantFreePreviewLimit) }}</p>
                </div>
            </div>

            <x-alert type="info">
                {{ __('This applies to every vacancy. Preview applicants are ranked by match score (applicants without a match rank last), and previews already shown stay shown when the limit rises.') }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save free applicant preview limit') }}</x-button>
                <p class="text-sm text-ink-muted">{{ __('Maximum: :max', ['max' => $maxFreePreviewLimit]) }}</p>
            </div>
        </form>
    </x-card>

    <x-card :title="__('Jobseeker appointment deposit')" :description="__('Set the service charge a jobseeker pays to schedule an interview appointment, and how much is refundable if they attend but are not selected.')">
        <form method="POST" action="{{ route('admin.settings.appointment.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    name="appointment_amount"
                    type="number"
                    step="0.01"
                    min="0.01"
                    :label="__('Deposit amount (:currency)', ['currency' => $appointmentCurrency])"
                    :value="old('appointment_amount', number_format($appointmentAmountMinor / 100, 2, '.', ''))"
                    :hint="__('Total charged to the jobseeker. New payments use this amount; existing payments keep theirs.')"
                    required
                />

                <x-input
                    name="refundable_amount"
                    type="number"
                    step="0.01"
                    min="0"
                    :label="__('Refundable amount (:currency)', ['currency' => $appointmentCurrency])"
                    :value="old('refundable_amount', number_format($appointmentRefundableMinor / 100, 2, '.', ''))"
                    :hint="__('Refunded when the candidate attends but the employer does not select them. Must not exceed the deposit.')"
                    required
                />
            </div>

            <x-alert type="info">
                {{ __('Non-refundable portion: :amount. If the candidate is hired or placed, nothing is refunded; if they attend but are not selected, the refundable amount above is returned.', ['amount' => $appointmentCurrency.' '.number_format($appointmentNonRefundableMinor / 100, 2)]) }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save appointment deposit') }}</x-button>
                <p class="text-sm text-ink-muted">{{ __('Current: :amount total · :refundable refundable', ['amount' => $appointmentCurrency.' '.number_format($appointmentAmountMinor / 100, 2), 'refundable' => $appointmentCurrency.' '.number_format($appointmentRefundableMinor / 100, 2)]) }}</p>
            </div>
        </form>
    </x-card>

    <x-card :title="__('Accommodation reserve deposit')" :description="__('Set the amount a jobseeker pays to reserve accommodation, and how much is refundable if the reservation is cancelled under the reserve terms.')">
        <form method="POST" action="{{ route('admin.settings.accommodation-reserve.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-input
                    name="accommodation_amount"
                    type="number"
                    step="0.01"
                    min="0.01"
                    :label="__('Deposit amount (:currency)', ['currency' => $accommodationCurrency])"
                    :value="old('accommodation_amount', number_format($accommodationAmountMinor / 100, 2, '.', ''))"
                    :hint="__('Total charged to reserve accommodation. New reservations use this amount; existing reservations keep theirs.')"
                    required
                />

                <x-input
                    name="accommodation_refundable_amount"
                    type="number"
                    step="0.01"
                    min="0"
                    :label="__('Refundable amount (:currency)', ['currency' => $accommodationCurrency])"
                    :value="old('accommodation_refundable_amount', number_format($accommodationRefundableMinor / 100, 2, '.', ''))"
                    :hint="__('Returned when a reservation is cancelled under the reserve terms. Must not exceed the deposit.')"
                    required
                />

                <x-input
                    name="accommodation_host_release_amount"
                    type="number"
                    step="0.01"
                    min="0"
                    :label="__('Owner release on arrival (:currency)', ['currency' => $accommodationCurrency])"
                    :value="old('accommodation_host_release_amount', number_format($accommodationHostReleaseMinor / 100, 2, '.', ''))"
                    :hint="__('Released to the property owner after the student lands and confirms the home matches the listing. Capped at the protection amount paid; any remainder is refunded to the student.')"
                />
            </div>

            <x-alert type="info">
                {{ __('Non-refundable portion: :amount. If the reservation goes ahead, nothing is refunded; if it is cancelled under the reserve terms, the refundable amount above is returned.', ['amount' => $accommodationCurrency.' '.number_format($accommodationNonRefundableMinor / 100, 2)]) }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save accommodation reserve deposit') }}</x-button>
                <p class="text-sm text-ink-muted">{{ __('Current: :amount total · :refundable refundable', ['amount' => $accommodationCurrency.' '.number_format($accommodationAmountMinor / 100, 2), 'refundable' => $accommodationCurrency.' '.number_format($accommodationRefundableMinor / 100, 2)]) }}</p>
            </div>
        </form>
    </x-card>

    <x-card :title="__('City autocomplete')" :description="__('Choose the provider used by city fields across profiles, vacancies, listings, and public filters.')">
        <form method="POST" action="{{ route('admin.settings.location-autocomplete.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <x-select name="provider" :label="__('Provider')" required>
                    @foreach ($locationProviderOptions as $value => $label)
                        <option value="{{ $value }}" @selected(old('provider', $locationProvider->value) === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </x-select>

                <x-input
                    name="photon_url"
                    type="url"
                    :label="__('Photon base URL')"
                    :value="$photonUrl"
                    maxlength="255"
                    :hint="__('Use the Photon server root, without /api. The public instance is photon.komoot.io.')"
                    placeholder="https://photon.komoot.io"
                />
            </div>

            <div class="space-y-2">
                <x-input
                    name="google_api_key"
                    type="password"
                    :label="__('Google Places API key')"
                    maxlength="500"
                    autocomplete="new-password"
                    :hint="$googleKeyConfigured
                        ? __('A Google key is saved. Leave blank to keep it.')
                        : __('Required when Google Places is selected.')"
                />

                @if ($googleKeyConfigured)
                    <x-badge variant="success">{{ __('Key saved') }}</x-badge>
                @endif

                @if ($googleKeyConfigured)
                    <label class="flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                        <input type="hidden" name="clear_google_api_key" value="0">
                        <input
                            type="checkbox"
                            name="clear_google_api_key"
                            value="1"
                            @checked(old('clear_google_api_key'))
                            class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20"
                        >
                        <span>
                            <span class="block text-sm font-medium text-ink">{{ __('Remove saved Google key') }}</span>
                            <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('Tick this only if you want to clear the stored key.') }}</span>
                        </span>
                    </label>
                @endif
            </div>

            <x-alert type="info">
                {{ __('Photon is free and needs no key. Google Places requires a billing-enabled Google Cloud project and a Places API (New) key. Provider changes apply immediately.') }}
            </x-alert>

            <div class="flex items-center gap-3">
                <x-button type="submit">{{ __('Save autocomplete settings') }}</x-button>
                <p class="text-sm text-ink-muted">{{ __('Current provider: :provider', ['provider' => $locationProvider->label()]) }}</p>
            </div>
        </form>
    </x-card>
</x-layouts.admin>
