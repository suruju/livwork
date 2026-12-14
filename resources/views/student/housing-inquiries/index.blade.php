<x-layouts.app :title="__('Housing inquiries')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Student') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('My housing inquiries') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Track the rooms you have asked about and see when a host reviews or accepts your inquiry.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('student.accommodation-reservations.index')" variant="secondary">{{ __('My reservations') }}</x-button>
                <x-button :href="route('student.dashboard')" variant="secondary">{{ __('Dashboard') }}</x-button>
                <x-button :href="route('housing.index')">{{ __('Browse housing') }}</x-button>
            </div>
        </header>

        <div class="mt-8">
            @if ($inquiries->isEmpty())
                <x-empty-state :title="__('No housing inquiries yet')" :description="__('Find a room that fits your budget and move-in plans, then send the host a short inquiry.')">
                    <x-slot:action>
                        <x-button :href="route('housing.index')">{{ __('Browse housing') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-table :headers="[__('Home'), __('Host'), __('Status'), __('Move-in'), __('Sent'), __('Actions')]">
                    @foreach ($inquiries as $inquiry)
                        <tr>
                            <td class="px-4 py-4">
                                <div class="min-w-48">
                                    <a href="{{ route('student.housing-inquiries.show', $inquiry) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $inquiry->property->title }}</a>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $inquiry->property->city }}, {{ $inquiry->property->country }}</p>
                                </div>
                            </td>

                            <td class="px-4 py-4 text-ink-muted">
                                {{ $inquiry->property->hostProfile->user->name }}
                            </td>

                            <td class="px-4 py-4">
                                <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">
                                {{ $inquiry->move_in_date->format('j M Y') }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">
                                {{ $inquiry->created_at->format('j M Y') }}
                            </td>

                            <td class="px-4 py-4">
                                <x-button :href="route('student.housing-inquiries.show', $inquiry)" variant="ghost">{{ __('View') }}</x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$inquiries" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
