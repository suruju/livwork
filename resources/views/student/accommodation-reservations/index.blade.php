<x-layouts.app :title="__('My reservations')">
    <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Housing') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('My reservations') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Reservation requests you have sent to shared residences, and how each host responded.') }}</p>
            </div>
            <x-button :href="route('housing.index')" variant="secondary">{{ __('Browse housing') }}</x-button>
        </header>

        <div class="mt-8">
            @if ($reservations->isEmpty())
                <x-empty-state :title="__('No reservations yet')" :description="__('When a listing accepts reservations, you can request your exact dates from its page.')" />
            @else
                <x-table :headers="[__('Home'), __('Host'), __('Dates'), __('Guests'), __('Status'), __('')]">
                    @foreach ($reservations as $reservation)
                        <tr>
                            <td class="px-4 py-4">
                                <a href="{{ route('housing.show', $reservation->property) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $reservation->property->title }}</a>
                                <p class="mt-1 text-xs text-ink-muted">{{ $reservation->property->city }}, {{ $reservation->property->country }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $reservation->property->hostProfile?->user?->name }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $reservation->check_in->format('j M Y') }} – {{ $reservation->check_out->format('j M Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $reservation->guests }}</td>
                            <td class="whitespace-nowrap px-4 py-4"><x-badge :variant="$reservation->status->badgeVariant()">{{ $reservation->status->label() }}</x-badge></td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                <x-button :href="route('student.accommodation-reservations.show', $reservation)" variant="secondary">{{ __('View') }}</x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$reservations" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
