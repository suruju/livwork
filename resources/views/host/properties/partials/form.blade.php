@php
    $property ??= null;
    $selectedAmenities = old('amenities', $property?->amenities ?? []);
    $selectedAmenities = is_array($selectedAmenities) ? $selectedAmenities : [];
    $selectedSafety = old('safety_features', $property?->safety_features ?? []);
    $selectedSafety = is_array($selectedSafety) ? $selectedSafety : [];
    $timeValue = fn (?string $time): ?string => $time ? substr($time, 0, 5) : null;
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="space-y-6"
    x-data="{
        category: @js(old('accommodation_category', $property?->accommodation_category?->value ?? '')),
        billsIncluded: @js((bool) old('bills_included', $property?->bills_included ?? false)),
        advanceBooking: @js((bool) old('advance_booking_allowed', $property?->advance_booking_allowed ?? false)),
        acceptsReservations: @js((bool) old('accepts_reservations', $property?->accepts_reservations ?? false)),
        monthlyRent: @js((int) old('monthly_rent', $property?->monthly_rent ?? 0)),
        deposit: @js((int) old('deposit', $property?->deposit ?? 0)),
        cleaningAmount: @js((int) old('cleaning_amount', $property?->cleaning_amount ?? 0)),
        otherFeesAmount: @js((int) old('other_fees_amount', $property?->other_fees_amount ?? 0)),
        currencyCode: @js(old('currency', $property?->currency ?? 'GBP')),
    }"
>
    @csrf

    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <x-card :title="__('Property overview')" :description="__('Start with the details a student would scan first.')">
        <div class="space-y-5">
            <x-input name="title" :label="__('Listing title')" :value="$property?->title" required maxlength="140" placeholder="{{ __('e.g. Sunny room near city centre') }}" />

            <x-select name="accommodation_category" :label="__('Accommodation category')" x-model="category" :hint="__('Required before you submit for review. This helps us show the right questions below.')">
                <option value="">{{ __('Select accommodation category') }}</option>
                @foreach ($categories as $value => $label)
                    <option value="{{ $value }}" @selected(old('accommodation_category', $property?->accommodation_category?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-textarea name="summary" :label="__('Short summary')" :value="$property?->summary" :rows="2" maxlength="280" required :hint="__('One or two lines shown on the housing board.')" placeholder="{{ __('A bright private room in a quiet shared house with fast transport links.') }}" />

            <x-textarea name="description" :label="__('Full description')" :value="$property?->description" :rows="8" maxlength="8000" required placeholder="{{ __('Describe the room, the shared spaces, the neighbourhood, and what makes the home comfortable.') }}" />
        </div>
    </x-card>

    <x-card :title="__('Location and cost')" :description="__('Clear costs help students compare safely.')">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-city-autocomplete name="city" :label="__('City')" :value="$property?->city" required maxlength="80" placeholder="{{ __('e.g. Manchester') }}" country-input="country" />

            <x-input name="country" :label="__('Country')" :value="$property?->country" required maxlength="80" placeholder="{{ __('e.g. United Kingdom') }}" />

            <x-input name="address_area" :label="__('Area or neighbourhood')" :value="$property?->address_area" maxlength="120" :hint="__('Shown publicly so use an area rather than a full street address.')" placeholder="{{ __('e.g. Fallowfield') }}" />

            <x-input name="available_from" type="date" :label="__('Available from')" :value="$property?->available_from?->format('Y-m-d')" required />

            <x-input name="address_line" :label="__('Street address (private)')" :value="$property?->address_line" maxlength="190" :hint="__('Optional and private by default. Only shown publicly if you switch the address visibility setting below on.')" placeholder="{{ __('e.g. 12 Maple Street, Flat 3') }}" />

            <x-input name="postal_code" :label="__('Postal code (private)')" :value="$property?->postal_code" maxlength="20" placeholder="{{ __('e.g. M14 6LE') }}" />

            <x-input name="latitude" :label="__('Latitude (optional)')" :value="$property?->latitude" placeholder="{{ __('e.g. 53.4808') }}" />
            <x-input name="longitude" :label="__('Longitude (optional)')" :value="$property?->longitude" placeholder="{{ __('e.g. -2.2426') }}" />
        </div>

        <label class="mt-5 flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
            <input type="hidden" name="address_public" value="0">
            <input type="checkbox" name="address_public" value="1" @checked((bool) old('address_public', $property?->address_public ?? false)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
            <span>
                <span class="block text-sm font-medium text-ink">{{ __('Show my precise address publicly') }}</span>
                <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('Off by default: visitors see only the area and city. Turn this on only if you are comfortable sharing the street address.') }}</span>
            </span>
        </label>

        <div class="mt-5">
            <x-input name="google_maps_url" type="url" :label="__('Google Maps link')" :value="$property?->google_maps_url" maxlength="2048" placeholder="https://maps.app.goo.gl/..." :hint="__('Optional. Paste the link from Google Maps (Share) so students can open the exact location in Google Maps.')" />
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-3">
            <x-input name="monthly_rent" type="number" :label="__('Monthly rent')" :value="$property?->monthly_rent" required min="0" max="100000" placeholder="e.g. 650" x-model.number="monthlyRent" />

            <x-select name="currency" :label="__('Currency')" required x-model="currencyCode">
                @foreach ($currencies as $code => $symbol)
                    <option value="{{ $code }}" @selected(old('currency', $property?->currency ?? 'GBP') === $code)>{{ $code }} ({{ $symbol }})</option>
                @endforeach
            </x-select>

            <x-input name="deposit" type="number" :label="__('Deposit (refundable)')" :value="$property?->deposit" min="0" max="100000" :hint="__('Leave blank if no deposit.')" x-model.number="deposit" />
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-3">
            <x-input name="weekly_rent" type="number" :label="__('Weekly rent (optional)')" :value="$property?->weekly_rent" min="0" max="100000" placeholder="{{ __('Leave blank if not offered') }}" />
            <x-input name="daily_rent" type="number" :label="__('Daily rent (optional)')" :value="$property?->daily_rent" min="0" max="100000" placeholder="{{ __('Leave blank if not offered') }}" />
            <x-input name="internet_speed_mbps" type="number" :label="__('Internet speed (Mbps, optional)')" :value="$property?->internet_speed_mbps" min="0" max="10000" placeholder="{{ __('e.g. 100') }}" />
        </div>

        <label class="mt-5 flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
            <input type="hidden" name="bills_included" value="0">
            <input
                type="checkbox"
                name="bills_included"
                value="1"
                x-model="billsIncluded"
                @checked((bool) old('bills_included', $property?->bills_included ?? false))
                class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20"
            >
            <span>
                <span class="block text-sm font-medium text-ink">{{ __('Bills included') }}</span>
                <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('Tick this if utilities such as heating, water, and internet are included in the rent.') }}</span>
            </span>
        </label>

        <div x-show="! billsIncluded" x-cloak class="mt-5 grid gap-5 sm:grid-cols-2">
            <x-input name="utilities_amount" type="number" :label="__('Utilities per month (optional)')" :value="$property?->utilities_amount" min="0" max="100000" :hint="__('Only needed when bills are not included.')" />
            <x-input name="internet_amount" type="number" :label="__('Internet per month (optional)')" :value="$property?->internet_amount" min="0" max="100000" />
            <x-input name="cleaning_amount" type="number" :label="__('One-time cleaning fee (optional)')" :value="$property?->cleaning_amount" min="0" max="100000" :hint="__('Charged once at move-in, not monthly.')" x-model.number="cleaningAmount" />
            <div class="grid grid-cols-2 gap-3">
                <x-input name="other_fees_amount" type="number" :label="__('Other one-time fee')" :value="$property?->other_fees_amount" min="0" max="100000" x-model.number="otherFeesAmount" />
                <x-input name="other_fees_label" :label="__('Fee name')" :value="$property?->other_fees_label" maxlength="80" placeholder="{{ __('e.g. Application fee') }}" />
            </div>
        </div>

        <div class="mt-5 rounded-xl border border-line bg-panel-strong/40 p-4 text-sm" x-show="monthlyRent > 0 || deposit > 0 || cleaningAmount > 0 || otherFeesAmount > 0">
            <p class="font-medium text-ink">{{ __('Estimated move-in cost') }}</p>
            <dl class="mt-2 space-y-1 text-ink-muted">
                <div class="flex justify-between gap-4" x-show="monthlyRent > 0"><dt>{{ __('First month rent (recurring)') }}</dt><dd class="font-medium text-ink"><span x-text="currencyCode"></span> <span x-text="Number(monthlyRent || 0).toLocaleString()"></span></dd></div>
                <div class="flex justify-between gap-4" x-show="deposit > 0"><dt>{{ __('Refundable deposit') }}</dt><dd class="font-medium text-ink"><span x-text="currencyCode"></span> <span x-text="Number(deposit || 0).toLocaleString()"></span></dd></div>
                <div class="flex justify-between gap-4" x-show="cleaningAmount > 0"><dt>{{ __('Cleaning fee (one-time)') }}</dt><dd class="font-medium text-ink"><span x-text="currencyCode"></span> <span x-text="Number(cleaningAmount || 0).toLocaleString()"></span></dd></div>
                <div class="flex justify-between gap-4" x-show="otherFeesAmount > 0"><dt>{{ __('Other one-time fees') }}</dt><dd class="font-medium text-ink"><span x-text="currencyCode"></span> <span x-text="Number(otherFeesAmount || 0).toLocaleString()"></span></dd></div>
            </dl>
            <p class="mt-2 text-xs leading-5 text-ink-muted">{{ __('Shown as separate lines so recurring rent, the refundable deposit, and one-time charges are never bundled into one misleading total.') }}</p>
        </div>
    </x-card>

    <x-card :title="__('Room and occupancy details')" :description="__('Set expectations about the space and the stay.')">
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

            <x-input name="available_rooms" type="number" :label="__('Available rooms')" :value="$property?->available_rooms" min="0" max="50" :hint="__('Optional. How many rooms like this are available.')" />

            <x-input name="area_dimension" :label="__('Area / dimensions')" :value="$property?->area_dimension" maxlength="80" placeholder="{{ __('e.g. 15 × 16 ft · 240 sq ft') }}" :hint="__('Optional. The size or dimensions of the room, house, or apartment.')" />

            <div x-show="['', 'private_room_shared_property', 'shared_bedroom'].includes(category)">
                <x-input name="people_sharing_room" type="number" :label="__('People sharing the room')" :value="$property?->people_sharing_room" min="0" max="20" :hint="__('Optional. For shared bedrooms only.')" />
            </div>

            <x-select name="bathroom_arrangement" :label="__('Bathroom')">
                <option value="">{{ __('Not specified') }}</option>
                @foreach ($arrangements as $value => $label)
                    <option value="{{ $value }}" @selected(old('bathroom_arrangement', $property?->bathroom_arrangement?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-select name="kitchen_arrangement" :label="__('Kitchen')">
                <option value="">{{ __('Not specified') }}</option>
                @foreach ($arrangements as $value => $label)
                    <option value="{{ $value }}" @selected(old('kitchen_arrangement', $property?->kitchen_arrangement?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-select name="entrance_arrangement" :label="__('Entrance')">
                <option value="">{{ __('Not specified') }}</option>
                @foreach ($arrangements as $value => $label)
                    <option value="{{ $value }}" @selected(old('entrance_arrangement', $property?->entrance_arrangement?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-select name="furnishing_status" :label="__('Furnishing status')">
                <option value="">{{ __('Not specified') }}</option>
                @foreach ($furnishingStatuses as $value => $label)
                    <option value="{{ $value }}" @selected(old('furnishing_status', $property?->furnishing_status?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-input name="bed_type" :label="__('Bed type (optional)')" :value="$property?->bed_type" maxlength="80" placeholder="{{ __('e.g. Single bed, double bed') }}" />

            <label class="flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                <input type="hidden" name="has_storage" value="0">
                <input type="checkbox" name="has_storage" value="1" @checked((bool) old('has_storage', $property?->has_storage ?? false)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                <span>
                    <span class="block text-sm font-medium text-ink">{{ __('Storage available') }}</span>
                    <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('Wardrobe, drawers, or other storage for belongings.') }}</span>
                </span>
            </label>
        </div>
    </x-card>

    <x-card :title="__('Availability')" :description="__('When students can move in and how far ahead they can book.')">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="available_until" type="date" :label="__('Available until (optional)')" :value="$property?->available_until?->format('Y-m-d')" :hint="__('Leave blank if there is no end date.')" />

            <x-input name="maximum_stay_months" type="number" :label="__('Maximum stay (months, optional)')" :value="$property?->maximum_stay_months" min="1" max="36" placeholder="{{ __('No maximum') }}" />
        </div>

        <label class="mt-5 flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
            <input type="hidden" name="advance_booking_allowed" value="0">
            <input type="checkbox" name="advance_booking_allowed" value="1" x-model="advanceBooking" @checked((bool) old('advance_booking_allowed', $property?->advance_booking_allowed ?? false)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
            <span>
                <span class="block text-sm font-medium text-ink">{{ __('Allow advance booking') }}</span>
                <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('Students can enquire about future move-in dates within the period below.') }}</span>
            </span>
        </label>

        <div class="mt-5 max-w-sm" x-show="advanceBooking" x-cloak>
            <x-input name="max_advance_booking_months" type="number" :label="__('Maximum advance booking (months)')" :value="$property?->max_advance_booking_months" min="1" max="36" required />
        </div>
    </x-card>

    <x-card :title="__('Amenities and facilities')" :description="__('Show what is available. Only tick what students can really use.')">
        <div class="space-y-6">
            @foreach ($amenityGroups as $groupLabel => $groupAmenities)
                <div>
                    <p class="text-sm font-medium text-ink">{{ $groupLabel }}</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($groupAmenities as $value)
                            <label class="flex items-center gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3 text-sm text-ink">
                                <input type="checkbox" name="amenities[]" value="{{ $value }}" @checked(in_array($value, $selectedAmenities, true)) class="h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                                <span>{{ __($amenities[$value] ?? $value) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @error('amenities')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
            @error('amenities.*')
                <p class="text-sm text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </x-card>

    <x-card :title="__('Shared living and house rules')" :description="__('How the home is shared and what students should expect.')">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="current_residents" type="number" :label="__('Current residents')" :value="$property?->current_residents" min="0" max="50" :hint="__('Optional. Including you, if you live here.')" />

            <x-input name="quiet_hours" :label="__('Quiet hours (optional)')" :value="$property?->quiet_hours" maxlength="80" placeholder="{{ __('e.g. After 10pm') }}" />

            @foreach (['guest_policy' => __('Guest policy'), 'overnight_guest_policy' => __('Overnight guest policy'), 'smoking_policy' => __('Smoking policy'), 'pet_policy' => __('Pet policy'), 'alcohol_policy' => __('Alcohol policy'), 'cleaning_responsibility' => __('Cleaning responsibilities'), 'cleaning_frequency' => __('Cleaning frequency')] as $field => $label)
                <x-select name="{{ $field }}" :label="$label">
                    <option value="">{{ __('Not specified') }}</option>
                    @foreach ($policyOptions[$field] ?? [] as $value => $optionLabel)
                        <option value="{{ $value }}" @selected(old($field, $property?->{$field}) === $value)>{{ $optionLabel }}</option>
                    @endforeach
                </x-select>
            @endforeach
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2">
            <label class="flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                <input type="hidden" name="owner_lives_on_property" value="0">
                <input type="checkbox" name="owner_lives_on_property" value="1" @checked((bool) old('owner_lives_on_property', $property?->owner_lives_on_property ?? false)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                <span class="text-sm font-medium text-ink">{{ __('Owner lives on the property') }}</span>
            </label>

            <label class="flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                <input type="hidden" name="shared_living_room" value="0">
                <input type="checkbox" name="shared_living_room" value="1" @checked((bool) old('shared_living_room', $property?->shared_living_room ?? false)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                <span class="text-sm font-medium text-ink">{{ __('Shared living room') }}</span>
            </label>
        </div>

        <div class="mt-5">
            <x-textarea name="house_rules" :label="__('Other house rules')" :value="$property?->house_rules" :rows="4" maxlength="3000" :hint="__('Optional. Anything else students should know — use plain, welcoming language.')" placeholder="{{ __('No smoking indoors. Quiet after 10pm. Shared cleaning rota.') }}" />
        </div>
    </x-card>

    <x-card :title="__('Safety and accessibility')" :description="__('Optional declarations about safety features. These are owner-provided and are not independently verified by LivWork.')">
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($safetyFeatures as $value => $label)
                <label class="flex items-center gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3 text-sm text-ink">
                    <input type="checkbox" name="safety_features[]" value="{{ $value }}" @checked(in_array($value, $selectedSafety, true)) class="h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                    <span>{{ __($label) }}</span>
                </label>
            @endforeach
        </div>
        <p class="mt-3 text-xs leading-5 text-ink-muted">{{ __('Please do not add sensitive security details (alarm codes, lock combinations) here or in photos.') }}</p>

        @error('safety_features.*')
            <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
        @enderror
    </x-card>

    <x-card :title="__('Reservation and protection settings')" :description="__('How reservations and arrivals work. Protection eligibility is decided by LivWork after verification — it cannot be selected by owners.')">
        <label class="flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
            <input type="hidden" name="accepts_reservations" value="0">
            <input type="checkbox" name="accepts_reservations" value="1" x-model="acceptsReservations" @checked((bool) old('accepts_reservations', $property?->accepts_reservations ?? false)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
            <span>
                <span class="block text-sm font-medium text-ink">{{ __('Accept reservations') }}</span>
                <span class="mt-1 block text-xs leading-5 text-ink-muted">{{ __('Students can reserve this room for agreed dates once a reservation is confirmed with the platform.') }}</span>
            </span>
        </label>

        <div x-show="acceptsReservations" x-cloak class="mt-5 space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="max_advance_reservation_months" type="number" :label="__('Maximum advance reservation (months)')" :value="$property?->max_advance_reservation_months" min="1" max="36" required />

                <x-select name="cancellation_policy" :label="__('Cancellation policy')" required>
                    <option value="">{{ __('Select cancellation policy') }}</option>
                    @foreach ($cancellationPolicies as $value => $label)
                        <option value="{{ $value }}" @selected(old('cancellation_policy', $property?->cancellation_policy?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </x-select>

                <x-input name="check_in_time" type="time" :label="__('Check-in time')" :value="$timeValue($property?->check_in_time)" required />
                <x-input name="latest_check_in_time" type="time" :label="__('Latest check-in time (optional)')" :value="$timeValue($property?->latest_check_in_time)" />
                <x-input name="check_out_time" type="time" :label="__('Check-out time')" :value="$timeValue($property?->check_out_time)" required />
                <x-input name="key_collection_arrangement" :label="__('Key collection / access')" :value="$property?->key_collection_arrangement" maxlength="190" placeholder="{{ __('e.g. Meet at the front door, or lockbox by arrangement') }}" />
                <x-input name="arrival_communication_preference" :label="__('Arrival-day contact preference')" :value="$property?->arrival_communication_preference" maxlength="190" placeholder="{{ __('e.g. Message on the day to confirm arrival time') }}" />
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                    <input type="hidden" name="manager_available_on_arrival" value="0">
                    <input type="checkbox" name="manager_available_on_arrival" value="1" @checked((bool) old('manager_available_on_arrival', $property?->manager_available_on_arrival ?? false)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                    <span class="text-sm font-medium text-ink">{{ __('Owner or manager available at arrival') }}</span>
                </label>

                <label class="flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                    <input type="hidden" name="emergency_contact_available" value="0">
                    <input type="checkbox" name="emergency_contact_available" value="1" @checked((bool) old('emergency_contact_available', $property?->emergency_contact_available ?? false)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                    <span class="text-sm font-medium text-ink">{{ __('Emergency contact available during the stay') }}</span>
                </label>
            </div>

            <label class="flex items-start gap-3 rounded-xl border border-line bg-panel-strong/40 p-4">
                <input type="hidden" name="protection_agreement" value="0">
                <input type="checkbox" name="protection_agreement" value="1" @checked((bool) old('protection_agreement', $property?->protection_agreement_accepted_at !== null)) class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                <span>
                    <span class="block text-sm font-medium text-ink">{{ __('I agree to the reservation commitment') }}</span>
                    <span class="mt-1 block text-xs leading-5 text-ink-muted">
                        {{ __('If LivWork accepts this listing for protected reservations, I will: reserve the agreed room for the accepted dates; keep the accommodation in the agreed condition; not double-book the room; reconfirm availability before arrival; provide access on the agreed date; comply with the booking agreement; and cooperate with the platform dispute-resolution process. Tick this box to record your agreement.') }}
                    </span>
                </span>
            </label>
        </div>
    </x-card>

    @if (! $property)
        <x-card :title="__('Photos')" :description="__('Optional now, but listings with photos are easier to trust.')">
            <div
                class="space-y-3 rounded-xl border-2 border-dashed p-4 transition"
                x-data="{ previews: [], dragOver: false }"
                :class="dragOver ? 'border-brand-400 bg-brand-50/60' : 'border-line'"
                @dragover.prevent="dragOver = true"
                @dragleave="dragOver = false"
                @drop.prevent="dragOver = false; $refs.photosInput.files = $event.dataTransfer.files; previews = Array.from($event.dataTransfer.files).map(file => URL.createObjectURL(file))"
            >
                <input
                    x-ref="photosInput"
                    type="file"
                    name="photos[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    @change="previews = Array.from($event.target.files).map(file => URL.createObjectURL(file))"
                    class="block w-full rounded-xl border border-line bg-panel px-3.5 py-2.5 text-sm text-ink-muted shadow-sm outline-none transition file:mr-4 file:rounded-lg file:border-0 file:bg-panel-strong file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-line/60 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
                >
                <p class="text-xs text-ink-muted">{{ __('Drag and drop photos here, or choose files. Up to :max photos in total, 5 MB each. JPG, PNG, or WebP.', ['max' => config('livwork.property_photos.max_total')]) }}</p>

                <div class="grid grid-cols-3 gap-3 sm:grid-cols-4" x-show="previews.length > 0">
                    <template x-for="preview in previews" :key="preview">
                        <img :src="preview" alt="" class="aspect-[4/3] w-full rounded-lg object-cover ring-1 ring-line">
                    </template>
                </div>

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
