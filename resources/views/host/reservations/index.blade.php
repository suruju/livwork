<x-layouts.app :title="__('Reservations')">
    <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand">{{ __('Host') }}</x-badge>
                    <x-badge>{{ __('Reservations') }}</x-badge>
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Reservation requests') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Students who requested exact dates at your listings. Confirming reserve those dates for them.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button :href="route('host.properties.index')" variant="secondary">{{ __('Your listings') }}</x-button>
                <x-button :href="route('host.dashboard')" variant="secondary">{{ __('Host dashboard') }}</x-button>
            </div>
        </header>

        <div class="mt-6 flex flex-wrap gap-2">
            @foreach ([['pending', __('Pending'), $counts['pending']], ['confirmed', __('Confirmed'), $counts['confirmed']], ['declined', __('Declined'), $counts['declined']], ['cancelled', __('Cancelled'), $counts['cancelled']], ['all', __('All'), null]] as [$value, $label, $count])
                <a href="{{ route('host.reservations.index', ['status' => $value]) }}" @class([
                    'inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium transition',
                    'bg-brand-600 text-white shadow-button' => $status === $value,
                    'border border-line bg-panel text-ink-muted hover:text-ink' => $status !== $value,
                ])>
                    {{ $label }}
                    @if ($count !== null)
                        <span @class([
                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                            'bg-white/20 text-white' => $status === $value,
                            'bg-panel-strong text-ink-muted' => $status !== $value,
                        ])>{{ number_format($count) }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        <div class="mt-6">
            @if ($reservations->isEmpty())
                <x-empty-state :title="__('No reservation requests here')" :description="__('When students request dates at a listing that accepts reservations, their requests appear here.')" />
            @else
                <x-table :headers="[__('Student'), __('Home'), __('Dates'), __('Guests'), __('Status'), __('')]">
                    @foreach ($reservations as $reservation)
                        <tr>
                            <td class="px-4 py-4">
                                <a href="{{ route('host.reservations.show', $reservation) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $reservation->studentProfile->user->name }}</a>
                                <p class="mt-1 text-xs text-ink-muted">{{ $reservation->studentProfile->headline }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-medium text-ink">{{ $reservation->property->title }}</p>
                                <p class="mt-1 text-xs text-ink-muted">{{ $reservation->property->city }}, {{ $reservation->property->country }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $reservation->check_in->format('j M Y') }} – {{ $reservation->check_out->format('j M Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $reservation->guests }}</td>
                            <td class="whitespace-nowrap px-4 py-4"><x-badge :variant="$reservation->status->badgeVariant()">{{ $reservation->status->label() }}</x-badge></td>
                            <td class="whitespace-nowrap px-4 py-4 text-right">
                                <x-button :href="route('host.reservations.show', $reservation)" variant="secondary">{{ __('Review') }}</x-button>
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
