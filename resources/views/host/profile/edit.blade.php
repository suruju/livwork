@php
    $user = auth()->user();
    $languageValue = old('languages', $profile->languages ?? []);
    $languageValue = is_array($languageValue) ? implode(', ', $languageValue) : $languageValue;
@endphp

<x-layouts.app :title="__('Host profile')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand">{{ __('Host') }}</x-badge>
                    <x-badge variant="success">{{ __('Verified') }}</x-badge>
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Your host profile') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Students see these details on your published listings, so make them clear, welcoming, and accurate.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('host.dashboard')" variant="secondary">{{ __('Host dashboard') }}</x-button>
                <x-button :href="route('host.properties.index')" variant="secondary">{{ __('Manage listings') }}</x-button>
            </div>
        </header>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <x-card :title="__('Host details')" :description="__('This information helps students feel confident before they reach out.')">
                    <form method="POST" action="{{ route('host.profile.update') }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="phone" :label="__('Phone')" :value="$profile->phone" maxlength="30" placeholder="{{ __('Include your country code') }}" />
                            <x-city-autocomplete name="city" :label="__('City')" :value="$profile->city" maxlength="80" placeholder="{{ __('e.g. Manchester') }}" country-input="country" />
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="country" :label="__('Country')" :value="$profile->country" maxlength="80" placeholder="{{ __('e.g. United Kingdom') }}" />
                            <x-input
                                name="languages"
                                :label="__('Languages')"
                                :value="$languageValue"
                                maxlength="255"
                                :hint="__('Separate languages with commas.')"
                                placeholder="{{ __('English, French, Arabic') }}"
                            />
                        </div>

                        <x-textarea
                            name="bio"
                            :label="__('About you')"
                            :value="$profile->bio"
                            rows="6"
                            maxlength="3000"
                            :hint="__('Share a little about your home, your neighbourhood, and what students can expect.')"
                            placeholder="{{ __('I have hosted international students for five years...') }}"
                        />

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line/80 pt-5">
                            <p class="text-xs text-ink-muted">{{ __('Your account name and email are managed in your main profile.') }}</p>
                            <x-button type="submit">{{ __('Save host profile') }}</x-button>
                        </div>
                    </form>
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-profile-photo-card
                    :profile="$profile"
                    :description="__('A photo helps students feel confident reaching out to you.')"
                    store-route="host.profile.photo.store"
                    destroy-route="host.profile.photo.destroy"
                />

                <x-card :title="__('Student preview')" :description="__('How your host card can read on a listing.')">
                    <div class="rounded-2xl border border-line bg-panel-strong/40 p-5">
                        <div class="flex items-center gap-3">
                            @if ($profile->avatar_url)
                                <img src="{{ $profile->avatar_url }}" alt="{{ __('Profile photo') }}" class="h-12 w-12 rounded-2xl border border-line object-cover">
                            @else
                                <span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-100 text-base font-semibold text-brand-700 ring-1 ring-inset ring-brand-200">
                                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-ink">{{ $user->name }}</p>
                                <p class="mt-1 text-sm text-ink-muted">{{ collect([$profile->city, $profile->country])->filter()->join(', ') ?: __('Location not added') }}</p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <x-badge variant="success">{{ __('Verified host') }}</x-badge>
                            @if ($profile->phone)
                                <x-badge>{{ __('Contact ready') }}</x-badge>
                            @endif
                        </div>

                        <p class="mt-4 line-clamp-5 text-sm leading-6 text-ink-muted">{{ $profile->bio ?: __('Your introduction will appear here once you add it.') }}</p>

                        @if (! empty($profile->languages))
                            <div class="mt-4 flex flex-wrap gap-2 border-t border-line/80 pt-4">
                                @foreach ($profile->languages as $language)
                                    <x-badge>{{ $language }}</x-badge>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-card>

                <x-card :title="__('Trust tips')">
                    <ul class="space-y-3 text-sm leading-6 text-ink-muted">
                        <li>{{ __('Use a phone number students can reach before arrival.') }}</li>
                        <li>{{ __('Describe the area honestly, including transport and nearby shops.') }}</li>
                        <li>{{ __('Keep languages current so students know how you will communicate.') }}</li>
                    </ul>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
