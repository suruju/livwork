<x-layouts.app :title="__('Reservation: :property', ['property' => $reservation->property->title])">
    <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('student.accommodation-reservations.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to my reservations') }}
        </a>

        <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :variant="$reservation->status->badgeVariant()">{{ $reservation->status->label() }}</x-badge>
                    @if ($reservation->property->isProtectionEligible())
                        <x-badge variant="violet">{{ __('Eligible for protected reservations') }}</x-badge>
                    @endif
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $reservation->property->title }}</h1>
                <p class="mt-2 text-sm text-ink-muted">{{ __('Hosted by :host', ['host' => $reservation->property->hostProfile?->user?->name ?? __('Your host')]) }}</p>
            </div>
            <x-button :href="route('housing.show', $reservation->property)" variant="secondary">{{ __('View home') }}</x-button>
        </header>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card :title="__('Your request')">
                    <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $reservation->message ?: __('No message added.') }}</div>
                </x-card>

                @if ($reservation->host_response)
                    <x-card :title="__('Host response')">
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $reservation->host_response }}</div>
                    </x-card>
                @endif
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Reservation details')">
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Check-in') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->check_in->format('j M Y') }}</dd></div>
                        <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Check-out') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->check_out->format('j M Y') }}</dd></div>
                        <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Guests') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->guests }}</dd></div>
                        <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Requested') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->created_at->format('j M Y') }}</dd></div>
                        @if ($reservation->confirmed_at)
                            <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Confirmed') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->confirmed_at->format('j M Y') }}</dd></div>
                        @endif
                    </dl>

                    @if ($reservation->isPending() || ($reservation->isConfirmed() && $reservation->check_in->isFuture()))
                        <form method="POST" action="{{ route('student.accommodation-reservations.cancel', $reservation) }}" class="mt-5 border-t border-line/80 pt-5">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" variant="danger" class="w-full" onclick="return confirm('{{ __('Cancel this reservation request?') }}')">{{ __('Cancel reservation') }}</x-button>
                        </form>
                    @endif
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
