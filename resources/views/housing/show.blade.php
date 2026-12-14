@php
    $host = $property->hostProfile->user;
    $amenityLabels = config('livwork.property_amenities');
    $safetyLabels = config('livwork.property_safety_features');
    $policyOptions = config('livwork.property_policy_options');
    $cover = $property->images->first();
    $imageCount = $property->images->count();
    $visibleImages = $property->images->take(5);
    $deposit = $property->deposit !== null
        ? config('livwork.currencies.'.$property->currency, $property->currency).number_format($property->deposit)
        : null;
@endphp

<x-layouts.app :title="$property->title">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('housing.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">&larr;</span>
            {{ __('Back to housing') }}
        </a>

        @if ($preview ?? false)
            <x-alert type="info" class="mt-4">{{ __('This is a preview of your listing as students will see it. It is not public yet.') }}</x-alert>
        @endif

        @if ($property->images->isNotEmpty())
            <div
                x-data="{ lightbox: null, images: @js($property->images->pluck('url')->values()->all()) }"
                class="relative mt-6"
            >
                @if ($imageCount === 1)
                    <button
                        type="button"
                        @click="lightbox = 0"
                        class="group relative block h-64 w-full overflow-hidden rounded-2xl shadow-card ring-1 ring-line transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 sm:h-[460px]"
                        aria-label="{{ __('View photo') }}"
                    >
                        <img src="{{ $cover->url }}" alt="{{ $property->title }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        <span class="absolute right-3 bottom-3 grid h-9 w-9 place-items-center rounded-full bg-ink/45 text-white opacity-0 transition group-hover:opacity-100" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 3.5h-5v5m13-5h-5m5 5v5h-5m-13 0v-5" /></svg>
                        </span>
                    </button>
                @elseif ($imageCount === 2)
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($visibleImages as $image)
                            <button
                                type="button"
                                @click="lightbox = {{ $loop->index }}"
                                class="group relative block h-52 w-full overflow-hidden rounded-2xl shadow-card ring-1 ring-line transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 sm:h-[440px]"
                                aria-label="{{ __('View photo :number', ['number' => $loop->iteration]) }}"
                            >
                                <img src="{{ $image->url }}" alt="{{ $loop->first ? $property->title : '' }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" @if (! $loop->first) loading="lazy" @endif>
                            </button>
                        @endforeach
                    </div>
                @elseif ($imageCount === 3)
                    <div class="grid grid-cols-2 gap-2 sm:h-[460px] sm:grid-cols-3 sm:grid-rows-2">
                        @foreach ($visibleImages as $image)
                            <button
                                type="button"
                                @click="lightbox = {{ $loop->index }}"
                                @class([
                                    'group relative block w-full overflow-hidden rounded-2xl shadow-card ring-1 ring-line transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500',
                                    'col-span-2 h-64 sm:col-span-2 sm:row-span-2 sm:h-full' => $loop->first,
                                    'h-40 sm:h-full' => ! $loop->first,
                                ])
                                aria-label="{{ __('View photo :number', ['number' => $loop->iteration]) }}"
                            >
                                <img src="{{ $image->url }}" alt="{{ $loop->first ? $property->title : '' }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" @if (! $loop->first) loading="lazy" @endif>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-2 sm:h-[460px] sm:grid-cols-4 sm:grid-rows-2">
                        @foreach ($visibleImages as $image)
                            <button
                                type="button"
                                @click="lightbox = {{ $loop->index }}"
                                @class([
                                    'group relative block w-full overflow-hidden rounded-2xl shadow-card ring-1 ring-line transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500',
                                    'col-span-2 h-64 sm:col-span-2 sm:row-span-2 sm:h-full' => $loop->first,
                                    'h-36 sm:h-full' => ! $loop->first,
                                    'col-span-2 sm:col-span-2' => $loop->last && $imageCount === 4,
                                ])
                                aria-label="{{ __('View photo :number', ['number' => $loop->iteration]) }}"
                            >
                                <img src="{{ $image->url }}" alt="{{ $loop->first ? $property->title : '' }}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" @if (! $loop->first) loading="lazy" @endif>

                                @if ($loop->last && $imageCount > 5)
                                    <span class="absolute inset-0 grid place-items-center bg-ink/55 text-center transition group-hover:bg-ink/65">
                                        <span>
                                            <span class="block text-2xl font-semibold text-white">+{{ $imageCount - 5 }}</span>
                                            <span class="mt-0.5 block text-xs font-medium tracking-wide text-white/85 uppercase">{{ __('More photos') }}</span>
                                        </span>
                                    </span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($imageCount > 1)
                    <button
                        type="button"
                        @click="lightbox = 0"
                        class="absolute right-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-panel/90 px-3 py-1.5 text-xs font-semibold text-ink shadow-card ring-1 ring-line backdrop-blur transition hover:bg-panel focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5.5c0-.8.7-1.5 1.5-1.5h2L8 6h8c.8 0 1.5.7 1.5 1.5v7c0 .8-.7 1.5-1.5 1.5h-11C4.2 16 3.5 15.3 3.5 14.5v-9ZM10 13.5a2.75 2.75 0 1 0 0-5.5 2.75 2.75 0 0 0 0 5.5Z" /></svg>
                        {{ trans_choice(':count photo|:count photos', $imageCount) }}
                    </button>
                @endif

                <div
                    x-show="lightbox !== null"
                    x-cloak
                    x-transition.opacity
                    class="fixed inset-0 z-50 flex items-center justify-center bg-ink/85 p-4 backdrop-blur-sm sm:p-10"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="'{{ __('Photo viewer') }}'"
                    @click.self="lightbox = null"
                    @keydown.escape.window="lightbox = null"
                >
                    <button type="button" @click="lightbox = null" class="absolute top-4 right-4 grid h-10 w-10 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white" aria-label="{{ __('Close photo viewer') }}">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="m5 5 10 10M15 5 5 15" /></svg>
                    </button>

                    @if ($imageCount > 1)
                        <button type="button" @click="lightbox = (lightbox - 1 + images.length) % images.length" class="absolute left-3 grid h-10 w-10 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white sm:left-6" aria-label="{{ __('Previous photo') }}">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12.5 15 7.5 10l5-5" /></svg>
                        </button>
                        <button type="button" @click="lightbox = (lightbox + 1) % images.length" class="absolute right-3 grid h-10 w-10 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white sm:right-6" aria-label="{{ __('Next photo') }}">
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m7.5 5 5 5-5 5" /></svg>
                        </button>
                    @endif

                    <figure class="max-h-full text-center">
                        <img :src="images[lightbox]" alt="" class="mx-auto max-h-[82vh] w-auto max-w-full rounded-2xl object-contain shadow-2xl">
                        <figcaption class="mt-3 text-sm font-medium text-white/85" x-text="lightbox !== null ? (lightbox + 1) + ' / ' + images.length : ''"></figcaption>
                    </figure>
                </div>
            </div>
        @else
            <div class="mt-6 grid aspect-[21/9] place-items-center rounded-2xl border border-line bg-gradient-to-br from-brand-100 via-panel-strong to-panel">
                <span class="text-sm font-semibold text-brand-700">{{ __('Photos coming soon') }}</span>
            </div>
        @endif

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-2xl border border-line bg-panel p-6 shadow-card sm:p-8">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="text-sm font-medium text-ink-muted">{{ collect([$property->address_public ? $property->address_line : null, $property->address_area, $property->city, $property->country])->filter()->join(', ') }}</p>
                            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $property->title }}</h1>
                            <p class="mt-3 text-sm text-ink-muted">{{ __('Hosted by :host', ['host' => $host->name]) }}</p>
                        </div>

                        <x-badge variant="success">{{ __('Verified host') }}</x-badge>
                    </div>

                    <p class="mt-6 text-base leading-7 text-ink-muted">{{ $property->summary }}</p>

                    <div class="mt-6 flex flex-wrap gap-2">
                        @if ($property->accommodation_category)
                            <x-badge variant="violet">{{ $property->accommodation_category->label() }}</x-badge>
                        @endif
                        @if ($property->isProtectionEligible())
                            <x-badge variant="violet">{{ __('Eligible for protected reservations') }}</x-badge>
                        @endif
                        <x-badge variant="brand">{{ $property->room_type->label() }}</x-badge>
                        <x-badge>{{ $property->property_type->label() }}</x-badge>
                        @if ($property->bills_included)
                            <x-badge variant="success">{{ __('Bills included') }}</x-badge>
                        @endif
                        <x-badge>{{ __('Available :date', ['date' => $property->available_from->format('j M Y')]) }}</x-badge>
                    </div>
                </div>

                <x-card :title="__('About this home')">
                    <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $property->description }}</div>
                </x-card>

                @if (! empty($property->amenities))
                    <x-card :title="__('Amenities')">
                        <div class="flex flex-wrap gap-2">
                            @foreach ($property->amenities as $amenity)
                                <x-badge>{{ __($amenityLabels[$amenity] ?? $amenity) }}</x-badge>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                @if ($property->house_rules)
                    <x-card :title="__('House rules')">
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $property->house_rules }}</div>
                    </x-card>
                @endif

                @php
                    $livingRows = array_filter([
                        __('Current residents') => $property->current_residents !== null ? trans_choice(':count resident|:count residents', $property->current_residents) : null,
                        __('Owner lives here') => $property->owner_lives_on_property !== null ? ($property->owner_lives_on_property ? __('Yes') : __('No')) : null,
                        __('Shared living room') => $property->shared_living_room !== null ? ($property->shared_living_room ? __('Yes') : __('No')) : null,
                        __('Guest policy') => $policyOptions['guest_policy'][$property->guest_policy] ?? null,
                        __('Overnight guests') => $policyOptions['overnight_guest_policy'][$property->overnight_guest_policy] ?? null,
                        __('Smoking policy') => $policyOptions['smoking_policy'][$property->smoking_policy] ?? null,
                        __('Pet policy') => $policyOptions['pet_policy'][$property->pet_policy] ?? null,
                        __('Alcohol policy') => $policyOptions['alcohol_policy'][$property->alcohol_policy] ?? null,
                        __('Cleaning') => $policyOptions['cleaning_responsibility'][$property->cleaning_responsibility] ?? null,
                        __('Cleaning frequency') => $policyOptions['cleaning_frequency'][$property->cleaning_frequency] ?? null,
                        __('Quiet hours') => $property->quiet_hours,
                    ]);
                @endphp

                @if ($livingRows !== [])
                    <x-card :title="__('Living arrangements')">
                        <dl class="grid gap-3 text-sm sm:grid-cols-2">
                            @foreach ($livingRows as $label => $value)
                                <div>
                                    <dt class="text-ink-muted">{{ $label }}</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </x-card>
                @endif

                @if (! empty($property->safety_features) || $property->emergency_contact_available !== null)
                    <x-card :title="__('Safety and accessibility')">
                        <div class="flex flex-wrap gap-2">
                            @foreach ($property->safety_features ?? [] as $feature)
                                <x-badge>{{ __($safetyLabels[$feature] ?? $feature) }}</x-badge>
                            @endforeach
                            @if ($property->emergency_contact_available)
                                <x-badge variant="success">{{ __('Emergency contact available') }}</x-badge>
                            @endif
                        </div>
                        <p class="mt-3 text-xs leading-5 text-ink-muted">{{ __('Owner-declared features, not independently verified by LivWork.') }}</p>
                    </x-card>
                @endif

                @if ($property->accepts_reservations)
                    <x-card :title="__('Reservations and arrival')">
                        <dl class="grid gap-3 text-sm sm:grid-cols-2">
                            @if ($property->check_in_time)
                                <div><dt class="text-ink-muted">{{ __('Check-in from') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ substr((string) $property->check_in_time, 0, 5) }}</dd></div>
                            @endif
                            @if ($property->latest_check_in_time)
                                <div><dt class="text-ink-muted">{{ __('Latest check-in') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ substr((string) $property->latest_check_in_time, 0, 5) }}</dd></div>
                            @endif
                            @if ($property->check_out_time)
                                <div><dt class="text-ink-muted">{{ __('Check-out by') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ substr((string) $property->check_out_time, 0, 5) }}</dd></div>
                            @endif
                            @if ($property->cancellation_policy)
                                <div><dt class="text-ink-muted">{{ __('Cancellation policy') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->cancellation_policy->label() }} — {{ $property->cancellation_policy->description() }}</dd></div>
                            @endif
                            @if ($property->key_collection_arrangement)
                                <div><dt class="text-ink-muted">{{ __('Key collection') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->key_collection_arrangement }}</dd></div>
                            @endif
                            @if ($property->manager_available_on_arrival !== null)
                                <div><dt class="text-ink-muted">{{ __('Host available at arrival') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->manager_available_on_arrival ? __('Yes') : __('By arrangement') }}</dd></div>
                            @endif
                        </dl>
                    </x-card>
                @endif
            </div>

            <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
                <x-card :title="__('Monthly cost')">
                    <p class="text-3xl font-semibold tracking-tight text-ink">{{ $property->rentLabel() }}</p>
                    <p class="mt-2 text-sm text-ink-muted">{{ $property->bills_included ? __('Bills included in the rent.') : __('Bills are not included in the rent.') }}</p>

                    <dl class="mt-5 space-y-3 border-t border-line pt-5 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Deposit') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $deposit ?? __('Not listed') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Available from') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->available_from->format('j M Y') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Minimum stay') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ trans_choice(':count month|:count months', $property->minimum_stay_months) }}</dd>
                        </div>

                        @if ($property->weekly_rent !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Weekly rent') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->moneyLabel($property->weekly_rent) }}</dd>
                            </div>
                        @endif

                        @if ($property->daily_rent !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Daily rent') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->moneyLabel($property->daily_rent) }}</dd>
                            </div>
                        @endif

                        @if (! $property->bills_included && $property->utilities_amount !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Utilities (monthly)') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->moneyLabel($property->utilities_amount) }}</dd>
                            </div>
                        @endif

                        @if (! $property->bills_included && $property->internet_amount !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Internet (monthly)') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->moneyLabel($property->internet_amount) }}</dd>
                            </div>
                        @endif

                        @if ($property->cleaning_amount !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Cleaning fee (one-time)') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->moneyLabel($property->cleaning_amount) }}</dd>
                            </div>
                        @endif

                        @if ($property->other_fees_amount !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ $property->other_fees_label ?: __('Other fees (one-time)') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->moneyLabel($property->other_fees_amount) }}</dd>
                            </div>
                        @endif

                        @if ($property->maximum_stay_months !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Maximum stay') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ trans_choice(':count month|:count months', $property->maximum_stay_months) }}</dd>
                            </div>
                        @endif

                        @if ($property->available_until)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Available until') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->available_until->format('j M Y') }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if (count($property->moveInEstimate()) > 1)
                        <div class="mt-5 border-t border-line pt-5">
                            <p class="text-sm font-medium text-ink">{{ __('Estimated move-in cost') }}</p>
                            <dl class="mt-2 space-y-2 text-sm text-ink-muted">
                                @foreach ($property->moveInEstimate() as $key => $amount)
                                    <div class="flex items-start justify-between gap-4">
                                        <dt>{{ match ($key) { 'first_month' => __('First month rent (recurring)'), 'deposit' => __('Refundable deposit'), 'cleaning' => __('Cleaning (one-time, non-refundable)'), default => __('Other fees (one-time, non-refundable)') } }}</dt>
                                        <dd class="font-medium text-ink">{{ $property->moneyLabel($amount) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif
                </x-card>

                <x-card :title="__('Room details')">
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Property type') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->property_type->label() }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Room type') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->room_type->label() }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Bedrooms') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->bedrooms ?? __('Not listed') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Bathrooms') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->bathrooms ?? __('Not listed') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Area / dimensions') }}</dt>
                            <dd class="max-w-[60%] text-right font-medium break-words text-ink">{{ $property->area_dimension ?? __('Not listed') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Maximum guests') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->max_guests }}</dd>
                        </div>

                        @if ($property->accommodation_category)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Accommodation category') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->accommodation_category->label() }}</dd>
                            </div>
                        @endif

                        @if ($property->available_rooms !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Available rooms') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->available_rooms }}</dd>
                            </div>
                        @endif

                        @if ($property->furnishing_status)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Furnishing') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->furnishing_status->label() }}</dd>
                            </div>
                        @endif

                        @if ($property->bed_type)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Bed type') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->bed_type }}</dd>
                            </div>
                        @endif

                        @if ($property->people_sharing_room !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('People sharing the room') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->people_sharing_room }}</dd>
                            </div>
                        @endif

                        @foreach ([__('Bathroom') => $property->bathroom_arrangement, __('Kitchen') => $property->kitchen_arrangement, __('Entrance') => $property->entrance_arrangement] as $arrangementLabel => $arrangement)
                            @if ($arrangement)
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-ink-muted">{{ $arrangementLabel }}</dt>
                                    <dd class="text-right font-medium text-ink">{{ $arrangement->label() }}</dd>
                                </div>
                            @endif
                        @endforeach

                        @if ($property->has_storage !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Storage') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ $property->has_storage ? __('Available') : __('Not available') }}</dd>
                            </div>
                        @endif

                        @if ($property->internet_speed_mbps !== null)
                            <div class="flex items-start justify-between gap-4">
                                <dt class="text-ink-muted">{{ __('Internet speed') }}</dt>
                                <dd class="text-right font-medium text-ink">{{ __(':speed Mbps', ['speed' => $property->internet_speed_mbps]) }}</dd>
                            </div>
                        @endif
                    </dl>
                </x-card>

                @if ($property->google_maps_url || ($property->address_public && $property->address_line))
                    <x-card :title="__('Location')">
                        <p class="flex items-center gap-1.5 text-sm text-ink-muted">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M10 17.5s5.5-4.7 5.5-9a5.5 5.5 0 1 0-11 0c0 4.3 5.5 9 5.5 9Z" />
                                <circle cx="10" cy="8.5" r="1.8" />
                            </svg>
                            {{ collect([$property->address_public ? $property->address_line : null, $property->address_public ? $property->postal_code : null, $property->address_area, $property->city, $property->country])->filter()->join(', ') }}
                        </p>

                        @if ($property->google_maps_url)
                            <div class="mt-4">
                                <x-button :href="$property->google_maps_url" target="_blank" rel="noopener" class="w-full">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                        <path d="M8 3.5H3.5V16.5H16.5V12M10.5 3.5h6v6M16 4 8.5 11.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    {{ __('View on Google Maps') }}
                                </x-button>
                            </div>
                        @endif
                    </x-card>
                @endif

                <x-card :title="__('About your host')">
                    <div class="flex items-center gap-3">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-100 text-base font-semibold text-brand-700 ring-1 ring-inset ring-brand-200">
                            {{ mb_strtoupper(mb_substr($host->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $host->name }}</p>
                            <p class="mt-1 text-sm text-ink-muted">{{ collect([$property->hostProfile->city, $property->hostProfile->country])->filter()->join(', ') ?: $property->city }}</p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-badge variant="success">{{ __('Verified host') }}</x-badge>
                    </div>

                    <p class="mt-4 text-sm leading-6 text-ink-muted">{{ $property->hostProfile->bio ?: __('This host has not added an introduction yet.') }}</p>

                    @if (! empty($property->hostProfile->languages))
                        <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                            @foreach ($property->hostProfile->languages as $language)
                                <x-badge>{{ $language }}</x-badge>
                            @endforeach
                        </div>
                    @endif
                </x-card>

                @if ($property->accepts_reservations && ! ($preview ?? false))
                    <x-card :title="__('Reserve this home')">
                        @guest
                            <p class="text-sm leading-6 text-ink-muted">{{ __('Log in or create a student account to request these dates. The host confirms availability before anything is reserved.') }}</p>
                            <div class="mt-4 flex flex-col gap-2">
                                <x-button :href="route('login')" class="w-full">{{ __('Log in') }}</x-button>
                                <x-button :href="route('register')" variant="secondary" class="w-full">{{ __('Create account') }}</x-button>
                            </div>
                        @else
                            @if (auth()->user()->isStudent())
                                @if ($reservation ?? null)
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                                        <span class="text-sm text-ink-muted">{{ __('Your reservation') }}</span>
                                        <x-badge :variant="$reservation->status->badgeVariant()">{{ $reservation->status->label() }}</x-badge>
                                    </div>
                                    <p class="mt-3 text-sm leading-6 text-ink-muted">{{ __(':from to :to · :guests guest(s)', ['from' => $reservation->check_in->format('j M Y'), 'to' => $reservation->check_out->format('j M Y'), 'guests' => $reservation->guests]) }}</p>
                                    <div class="mt-4">
                                        <x-button :href="route('student.accommodation-reservations.show', $reservation)" variant="secondary" class="w-full">{{ __('View reservation') }}</x-button>
                                    </div>
                                @else
                                    <p class="text-sm leading-6 text-ink-muted">{{ __('Request these dates and the host will confirm that the room is reserved for you. Minimum stay: :count month(s).', ['count' => $property->minimum_stay_months]) }}</p>
                                    <form method="POST" action="{{ route('student.accommodation-reservations.store', $property) }}" class="mt-4 space-y-4">
                                        @csrf
                                        <div class="grid gap-4 sm:grid-cols-2">
                                            <x-input name="check_in" type="date" :label="__('Check-in')" :value="$property->available_from->format('Y-m-d')" required />
                                            <x-input name="check_out" type="date" :label="__('Check-out')" :value="$property->available_from->copy()->addMonths(max(1, $property->minimum_stay_months))->format('Y-m-d')" required />
                                        </div>
                                        <x-input name="guests" type="number" :label="__('Guests')" value="1" min="1" :max="min(10, max(1, $property->max_guests))" required />
                                        <x-textarea name="message" :label="__('Message to host (optional)')" :rows="3" maxlength="2000" />
                                        <x-button type="submit" class="w-full">{{ __('Request reservation') }}</x-button>
                                    </form>
                                @endif
                            @else
                                <x-alert type="info">{{ __('Only student accounts can request reservations.') }}</x-alert>
                            @endif
                        @endguest
                    </x-card>
                @endif

                <x-card :title="__('Enquire about this room')">
                    @guest
                        <p class="text-sm leading-6 text-ink-muted">{{ __('Log in or create a student account to ask the host about availability, move-in dates, or the home.') }}</p>

                        <div class="mt-4 flex flex-col gap-2">
                            <x-button :href="route('login')" class="w-full">{{ __('Log in') }}</x-button>
                            <x-button :href="route('register')" variant="secondary" class="w-full">{{ __('Create account') }}</x-button>
                        </div>
                    @else
                        @if (auth()->user()->isStudent())
                            @if ($inquiry)
                                <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                                    <span class="text-sm text-ink-muted">{{ __('Your inquiry') }}</span>
                                    <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
                                </div>

                                <p class="mt-3 text-sm leading-6 text-ink-muted">{{ __('You sent this host an inquiry on :date.', ['date' => $inquiry->created_at->format('j M Y')]) }}</p>

                                <div class="mt-4">
                                    <x-button :href="route('student.housing-inquiries.show', $inquiry)" variant="secondary" class="w-full">{{ __('View inquiry') }}</x-button>
                                </div>
                            @else
                                <p class="text-sm leading-6 text-ink-muted">{{ __('Tell the host a little about your plans. They can see your student profile details when they review your inquiry.') }}</p>

                                <form method="POST" action="{{ route('student.housing-inquiries.store', $property) }}" class="mt-4 space-y-4">
                                    @csrf

                                    <x-textarea name="message" :label="__('Message')" :rows="4" :hint="__('Share your move-in plans, questions, or anything the host should know.')" required />

                                    <div class="grid gap-4 sm:grid-cols-3">
                                        <x-input name="move_in_date" type="date" :label="__('Move-in date')" :value="$property->available_from->format('Y-m-d')" required />
                                        <x-input name="stay_months" type="number" :label="__('Months')" :value="$property->minimum_stay_months" min="1" max="36" required />
                                        <x-input name="guests" type="number" :label="__('Guests')" :value="1" min="1" :max="min(10, max(1, $property->max_guests))" required />
                                    </div>

                                    <x-button type="submit" class="w-full">{{ __('Send inquiry') }}</x-button>
                                </form>
                            @endif
                        @else
                            <x-alert type="info">
                                {{ __('Only student accounts can send housing inquiries.') }}
                            </x-alert>
                        @endif
                    @endguest
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
