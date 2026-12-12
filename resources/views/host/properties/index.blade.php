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
                                <x-badge :variant="$property->status->badgeVariant()">{{ $property->status->label() }}</x-badge>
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
                                        <x-button :href="route('housing.show', $property)" variant="ghost">{{ __('View') }}</x-button>
                                    @endif

                                    <x-button :href="route('host.properties.edit', $property)" variant="secondary">{{ __('Edit') }}</x-button>

                                    @if ($property->status === \App\Enums\PropertyStatus::Published)
                                        <form method="POST" action="{{ route('host.properties.close', $property) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="ghost">{{ __('Close') }}</x-button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('host.properties.publish', $property) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="ghost">{{ __('Publish') }}</x-button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('host.properties.destroy', $property) }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-button type="submit" variant="ghost" class="text-rose-600 hover:text-rose-700" onclick="return confirm('{{ __('Delete this property? This cannot be undone.') }}')">
                                            {{ __('Delete') }}
                                        </x-button>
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
