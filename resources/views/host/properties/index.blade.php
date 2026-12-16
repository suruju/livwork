@php
    $profileIncomplete = blank($hostProfile->phone)
        || blank($hostProfile->city)
        || blank($hostProfile->country)
        || blank($hostProfile->bio)
        || empty($hostProfile->languages);
@endphp

<x-layouts.app :title="__('Host listings')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand">{{ __('Host') }}</x-badge>
                    <x-badge variant="success">{{ __('Verified') }}</x-badge>
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Your housing listings') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Create rooms, add photos, and publish the listings students can discover.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('host.profile.edit')" variant="secondary">{{ __('Host profile') }}</x-button>
                <x-button :href="route('host.dashboard')" variant="secondary">{{ __('Host dashboard') }}</x-button>
                <x-button :href="route('host.properties.create')">{{ __('Add property') }}</x-button>
            </div>
        </header>

        @if ($profileIncomplete)
            <x-alert type="warning" :title="__('Complete your host profile')" class="mt-6">
                {{ __('Students see your host details on every listing. Add your contact details, city, and introduction before publishing.') }}
                <a href="{{ route('host.profile.edit') }}" class="ml-1 font-semibold underline underline-offset-2">{{ __('Update profile') }}</a>
            </x-alert>
        @endif

        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('Live listings') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $activeCount }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('Drafts') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $draftCount }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('Closed') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $closedCount }}</p>
            </x-card>
        </div>

        <div class="mt-6">
            @if ($properties->isEmpty())
                <x-empty-state :title="__('No properties yet')" :description="__('Add your first room, save it as a draft, then publish when it is ready for students.')">
                    <x-slot:action>
                        <x-button :href="route('host.properties.create')">{{ __('Add your first property') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-table :headers="[__('Property'), __('Status'), __('Location'), __('Rent'), __('Available'), __('Photos'), __('Actions')]">
                    @foreach ($properties as $property)
                        <tr>
                            <td class="px-4 py-4">
                                <a href="{{ route('host.properties.edit', $property) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $property->title }}</a>
                                <p class="mt-1 text-xs text-ink-muted">{{ $property->property_type->label() }} · {{ $property->room_type->label() }}</p>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <x-badge :variant="$property->status->badgeVariant()">{{ $property->status->label() }}</x-badge>
                                    @if ($property->isReserved())
                                        <x-badge variant="danger">{{ __('Reserved') }}</x-badge>
                                    @endif
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $property->city }}, {{ $property->country }}</td>

                            <td class="whitespace-nowrap px-4 py-4">
                                <p class="font-medium text-ink">{{ $property->rentLabel() }}</p>
                                @if ($property->bills_included)
                                    <p class="mt-1 text-xs text-emerald-700">{{ __('Bills included') }}</p>
                                @else
                                    <p class="mt-1 text-xs text-ink-muted">{{ __('Bills separate') }}</p>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $property->available_from->format('j M Y') }}</td>

                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ trans_choice(':count photo|:count photos', $property->images_count) }}</td>

                            <td class="px-4 py-4">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    @if ($property->isListed())
                                        <a href="{{ route('housing.show', $property) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-700 transition hover:bg-sky-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" title="{{ __('View') }}" aria-label="{{ __('View') }}">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                <path d="M3.5 10s1.7-4.5 6.5-4.5S16.5 10 16.5 10 14.8 14.5 10 14.5 3.5 10 3.5 10ZM10 7.8a2.2 2.2 0 1 0 0 4.4 2.2 2.2 0 0 0 0-4.4Z" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </a>
                                    @endif

                                    <a href="{{ route('host.properties.edit', $property) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-700 transition hover:bg-violet-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 4.5 19.5 7.5 9 18l-4 1 1-4L16.5 4.5Zm-2 2 3 3" />
                                        </svg>
                                    </a>

                                    @if ($property->status === \App\Enums\PropertyStatus::Published)
                                        <form method="POST" action="{{ route('host.properties.close', $property) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-700 transition hover:bg-amber-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" title="{{ __('Close') }}" aria-label="{{ __('Close') }}">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="8.5" />
                                                    <path stroke-linecap="round" d="m9.5 9.5 5 5m0-5-5 5" />
                                                </svg>
                                            </button>
                                        </form>
                                    @elseif (in_array($property->status, [\App\Enums\PropertyStatus::Draft, \App\Enums\PropertyStatus::Rejected, \App\Enums\PropertyStatus::ChangesRequested, \App\Enums\PropertyStatus::Closed], true))
                                        <form method="POST" action="{{ route('host.properties.submitReview', $property) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 transition hover:bg-emerald-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" title="{{ __('Submit for review') }}" aria-label="{{ __('Submit for review') }}">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5v-9m0 0-3 3m3-3 3 3M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('host.properties.destroy', $property) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-700 transition hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}" onclick="return confirm('{{ __('Delete this property? This cannot be undone.') }}')">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 7V5h4v2M6.5 7l1 13h9l1-13M10 11v5M14 11v5" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$properties" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
