@php
    $property ??= null;
    $selectedAmenities = old('amenities', $property?->amenities ?? []);
    $selectedAmenities = is_array($selectedAmenities) ? $selectedAmenities : [];
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
    @csrf

    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <x-card :title="__('Property overview')" :description="__('Start with the details a student would scan first.')">
        <div class="space-y-5">
            <x-input name="title" :label="__('Listing title')" :value="$property?->title" required maxlength="140" placeholder="{{ __('e.g. Sunny room near city centre') }}" />

            <x-textarea name="summary" :label="__('Short summary')" :value="$property?->summary" :rows="2" maxlength="280" required :hint="__('One or two lines shown on the housing board.')" placeholder="{{ __('A bright private room in a quiet shared house with fast transport links.') }}" />

            <x-textarea name="description" :label="__('Full description')" :value="$property?->description" :rows="8" maxlength="8000" required placeholder="{{ __('Describe the room, the shared spaces, the neighbourhood, and what makes the home comfortable.') }}" />
        </div>
    </x-card>

    <x-card :title="__('Location and cost')" :description="__('Clear costs help students compare safely.')">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-city-autocomplete name="city" :label="__('City')" :value="$property?->city" required maxlength="80" placeholder="{{ __('e.g. Manchester') }}" country-input="country" />

            <x-input name="country" :label="__('Country')" :value="$property?->country" required maxlength="80" placeholder="{{ __('e.g. United Kingdom') }}" />

            <x-input name="address_area" :label="__('Area or neighbourhood')" :value="$property?->address_area" maxlength="120" :hint="__('Use an area rather than a full street address.')" placeholder="{{ __('e.g. Fallowfield') }}" />

            <x-input name="available_from" type="date" :label="__('Available from')" :value="$property?->available_from?->format('Y-m-d')" required />
        </div>

        <div class="mt-5">
            <x-input name="google_maps_url" type="url" :label="__('Google Maps link')" :value="$property?->google_maps_url" maxlength="2048" placeholder="https://maps.app.goo.gl/..." :hint="__('Optional. Paste the link from Google Maps (Share) so students can open the exact location in Google Maps.')" />
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-3">
            <x-input name="monthly_rent" type="number" :label="__('Monthly rent')" :value="$property?->monthly_rent" required min="0" max="100000" placeholder="e.g. 650" />

            <x-select name="currency" :label="__('Currency')" required>
                @foreach ($currencies as $code => $symbol)
                    <option value="{{ $code }}" @selected(old('currency', $property?->currency ?? 'GBP') === $code)>{{ $code }} ({{ $symbol }})</option>
                @endforeach
            </x-select>

            <x-input name="deposit" type="number" :label="__('Deposit')" :value="$property?->deposit" min="0" max="100000" :hint="__('Leave blank if no deposit.')" />
        </div>

        <label class="mt-5 flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
            <input type="hidden" name="bills_included" value="0">
            <input
                type="checkbox"
                name="bills_included"
                value="1"
                @checked((bool) old('bills_included', $property?->bills_included ?? false))
                class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20"
            >
            <span>
                <span class="block text-sm font-medium text-ink">{{ __('Bills included') }}</span>
                <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('Tick this if utilities such as heating, water, and internet are included in the rent.') }}</span>
            </span>
        </label>
    </x-card>

    <x-card :title="__('Room details')" :description="__('Set expectations about the space and the stay.')">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-select name="property_type" :label="__('Property type')" required>
                <option value="">{{ __('Select property type') }}</option>
                @foreach ($propertyTypes as $value => $label)
                    <option value="{{ $value }}" @selected(old('property_type', $property?->property_type?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-select name="room_type" :label="__('Room type')" required>
                <option value="">{{ __('Select room type') }}</option>
                @foreach ($roomTypes as $value => $label)
                    <option value="{{ $value }}" @selected(old('room_type', $property?->room_type?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-input name="minimum_stay_months" type="number" :label="__('Minimum stay (months)')" :value="$property?->minimum_stay_months ?? 1" required min="1" max="36" />

            <x-input name="max_guests" type="number" :label="__('Maximum guests')" :value="$property?->max_guests ?? 1" required min="1" max="20" />

            <x-input name="bedrooms" type="number" :label="__('Bedrooms')" :value="$property?->bedrooms" min="0" max="20" :hint="__('Optional.')" />

            <x-input name="bathrooms" type="number" :label="__('Bathrooms')" :value="$property?->bathrooms" min="0" max="20" :hint="__('Optional.')" />

            <x-input name="area_dimension" :label="__('Area / dimensions')" :value="$property?->area_dimension" maxlength="80" placeholder="{{ __('e.g. 15 × 16 ft · 240 sq ft') }}" :hint="__('Optional. The size or dimensions of the room, house, or apartment.')" />
        </div>
    </x-card>

    <x-card :title="__('Amenities and house rules')" :description="__('Show what is available and how the home runs.')">
        <div class="space-y-5">
            <div>
                <p class="text-sm font-medium text-ink">{{ __('Amenities') }}</p>
                <p class="mt-1 text-xs text-ink-muted">{{ __('Select everything students can expect to use.') }}</p>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ($amenities as $value => $label)
                        <label class="flex items-center gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3 text-sm text-ink">
                            <input
                                type="checkbox"
                                name="amenities[]"
                                value="{{ $value }}"
                                @checked(in_array($value, $selectedAmenities, true))
                                class="h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20"
                            >
                            <span>{{ __($label) }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <x-textarea name="house_rules" :label="__('House rules')" :value="$property?->house_rules" :rows="5" maxlength="3000" :hint="__('Optional. Quiet hours, cleaning, visitors, smoking, or anything students should know.')" placeholder="{{ __('No smoking indoors. Quiet after 10pm. Shared cleaning rota.') }}" />
        </div>
    </x-card>

    @if (! $property)
        <x-card :title="__('Photos')" :description="__('Optional now, but listings with photos are easier to trust.')">
            <div class="space-y-3">
                <input
                    type="file"
                    name="photos[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    class="block w-full rounded-xl border border-line bg-panel px-3.5 py-2.5 text-sm text-ink-muted shadow-sm outline-none transition file:mr-4 file:rounded-lg file:border-0 file:bg-panel-strong file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-line/60 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
                >
                <p class="text-xs text-ink-muted">{{ __('Up to 8 photos, 5 MB each. JPG, PNG, or WebP.') }}</p>

                @error('photos')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror

                @error('photos.*')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </x-card>
    @endif

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <x-button :href="route('host.properties.index')" variant="secondary">{{ __('Cancel') }}</x-button>
        <x-button type="submit">{{ $submitLabel }}</x-button>
    </div>
</form>
