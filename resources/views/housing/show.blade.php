@php
    $host = $property->hostProfile->user;
    $amenityLabels = config('livwork.property_amenities');
    $cover = $property->images->first();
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

        @if ($property->images->isNotEmpty())
            <div class="mt-6 grid gap-2 overflow-hidden rounded-2xl border border-line bg-panel p-2 shadow-card sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <img src="{{ $cover->url }}" alt="{{ $property->title }}" class="aspect-[16/9] w-full rounded-xl object-cover">
                </div>

                @foreach ($property->images->skip(1) as $image)
                    <img src="{{ $image->url }}" alt="" class="aspect-[4/3] w-full rounded-xl object-cover" loading="lazy">
                @endforeach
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
                            <p class="text-sm font-medium text-ink-muted">{{ collect([$property->address_area, $property->city, $property->country])->filter()->join(', ') }}</p>
                            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $property->title }}</h1>
                            <p class="mt-3 text-sm text-ink-muted">{{ __('Hosted by :host', ['host' => $host->name]) }}</p>
                        </div>

                        <x-badge variant="success">{{ __('Verified host') }}</x-badge>
                    </div>

                    <p class="mt-6 text-base leading-7 text-ink-muted">{{ $property->summary }}</p>

                    <div class="mt-6 flex flex-wrap gap-2">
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
                    </dl>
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
                    </dl>
                </x-card>

                @if ($property->google_maps_url)
                    <x-card :title="__('Location')">
                        <p class="flex items-center gap-1.5 text-sm text-ink-muted">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M10 17.5s5.5-4.7 5.5-9a5.5 5.5 0 1 0-11 0c0 4.3 5.5 9 5.5 9Z" />
                                <circle cx="10" cy="8.5" r="1.8" />
                            </svg>
                            {{ collect([$property->address_area, $property->city, $property->country])->filter()->join(', ') }}
                        </p>

                        <div class="mt-4">
                            <x-button :href="$property->google_maps_url" target="_blank" rel="noopener" class="w-full">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <path d="M8 3.5H3.5V16.5H16.5V12M10.5 3.5h6v6M16 4 8.5 11.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                {{ __('View on Google Maps') }}
                            </x-button>
                        </div>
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
