<x-layouts.app :title="__('Housing')">
    <div class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-72 bg-gradient-to-b from-brand-50/80 to-transparent"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <x-badge variant="brand">{{ __('Housing board') }}</x-badge>
                    <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Find a room that feels like home.') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Compare rooms from verified hosts before you arrive, with clear costs, house rules, and availability.') }}</p>
                </div>

                @guest
                    <div class="flex flex-wrap gap-2">
                        <x-button :href="route('login')" variant="secondary">{{ __('Log in') }}</x-button>
                        <x-button :href="route('register')">{{ __('Create a profile') }}</x-button>
                    </div>
                @else
                    <div class="flex flex-wrap gap-2">
                        @if (auth()->user()->isVerifiedHost())
                            <x-button :href="route('host.properties.index')" variant="secondary">{{ __('Manage listings') }}</x-button>
                        @elseif (auth()->user()->isStudent())
                            <x-button :href="route('student.matches.index')" variant="secondary">{{ __('My matches') }}</x-button>
                        @endif

                        <x-button :href="route('home')" variant="secondary">{{ __('Dashboard') }}</x-button>
                    </div>
                @endguest
            </header>

            <div class="mt-8 grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
                <form method="GET" action="{{ route('housing.index') }}" class="h-fit rounded-2xl border border-line bg-panel p-4 shadow-card sm:p-5 lg:sticky lg:top-24">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-ink">{{ __('Filter homes') }}</h2>
                        <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 ring-1 ring-inset ring-brand-100">{{ __('Verified hosts') }}</span>
                    </div>

                    <div class="mt-5 space-y-4">
                        <x-input name="q" :label="__('Search')" :value="$filters['q'] ?? ''" maxlength="100" placeholder="{{ __('Room, area, or keyword') }}" />

                        <x-city-autocomplete name="city" :label="__('City')" :value="$filters['city'] ?? ''" maxlength="80" placeholder="{{ __('e.g. Manchester') }}" />

                        <x-select name="property_type" :label="__('Property type')">
                            <option value="">{{ __('Any property') }}</option>
                            @foreach ($propertyTypes as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['property_type'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </x-select>

                        <x-select name="room_type" :label="__('Room type')">
                            <option value="">{{ __('Any room') }}</option>
                            @foreach ($roomTypes as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['room_type'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </x-select>

                        <x-input name="max_rent" type="number" :label="__('Maximum monthly rent')" :value="$filters['max_rent'] ?? ''" min="0" max="100000" placeholder="{{ __('e.g. 700') }}" />
                    </div>

                    <div class="mt-5 space-y-3 border-t border-line pt-4">
                        <p class="text-sm text-ink-muted">{{ trans_choice(':count available home|:count available homes', $properties->total()) }}</p>

                        <x-button type="submit" class="w-full">{{ __('Search housing') }}</x-button>

                        @if (collect($filters)->filter()->isNotEmpty())
                            <x-button :href="route('housing.index')" variant="ghost" class="w-full">{{ __('Clear filters') }}</x-button>
                        @endif
                    </div>
                </form>

                <div class="min-w-0">
                    @if ($properties->isEmpty())
                        <x-empty-state :title="__('No homes match your filters')" :description="__('Try a broader search, another city, a higher rent, or clear the filters to see everything.')">
                            <x-slot:action>
                                <x-button :href="route('housing.index')" variant="secondary">{{ __('Clear filters') }}</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <div class="grid gap-5 sm:grid-cols-2">
                            @foreach ($properties as $property)
                                <x-property-card :property="$property" />
                            @endforeach
                        </div>

                        <div class="mt-4">
                            <x-pagination :paginator="$properties" />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
