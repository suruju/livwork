<x-layouts.app :title="__('Reservation: :student', ['student' => $reservation->studentProfile->user->name])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('host.reservations.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to reservations') }}
        </a>

        <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :variant="$reservation->status->badgeVariant()">{{ $reservation->status->label() }}</x-badge>
                    <x-badge>{{ __('Reservation request') }}</x-badge>
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $reservation->studentProfile->user->name }}</h1>
                <p class="mt-2 text-sm text-ink-muted">{{ __('Requested :date for :property', ['date' => $reservation->created_at->format('j M Y'), 'property' => $reservation->property->title]) }}</p>
            </div>
            <x-button :href="route('housing.show', $reservation->property)" variant="secondary">{{ __('View public listing') }}</x-button>
        </header>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card :title="__('Student message')">
                    <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $reservation->message ?: __('No message added.') }}</div>
                </x-card>

                <x-card :title="__('Student profile')">
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-ink-muted">{{ __('Email') }}</dt><dd class="mt-0.5"><a href="mailto:{{ $reservation->studentProfile->user->email }}" class="font-medium text-brand-700 underline-offset-2 hover:underline">{{ $reservation->studentProfile->user->email }}</a></dd></div>
                        <div><dt class="text-ink-muted">{{ __('Phone / WhatsApp') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $reservation->studentProfile->phone ?: __('Not provided') }}</dd></div>
                        <div><dt class="text-ink-muted">{{ __('Headline') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $reservation->studentProfile->headline ?: '—' }}</dd></div>
                        <div><dt class="text-ink-muted">{{ __('Location') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ collect([$reservation->studentProfile->current_city, $reservation->studentProfile->country])->filter()->join(', ') ?: '—' }}</dd></div>
                    </dl>
                </x-card>

                @if ($reservation->host_response)
                    <x-card :title="__('Your response')">
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $reservation->host_response }}</div>
                    </x-card>
                @endif

                <x-card :title="__('Home')">
                    <p class="font-semibold text-ink">{{ $reservation->property->title }}</p>
                    <p class="mt-1 text-sm text-ink-muted">{{ $reservation->property->city }}, {{ $reservation->property->country }} · {{ $reservation->property->rentLabel() }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-button :href="route('host.properties.edit', $reservation->property)" variant="secondary">{{ __('Edit listing') }}</x-button>
                    </div>
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Requested dates')">
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Check-in') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->check_in->format('j M Y') }}</dd></div>
                        <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Check-out') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->check_out->format('j M Y') }}</dd></div>
                        <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Guests') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->guests }}</dd></div>
                        <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Available rooms') }}</dt><dd class="text-right font-medium text-ink">{{ max(1, $reservation->property->available_rooms ?? 1) }}</dd></div>
                    </dl>

                    @if ($reservation->isPending() && ! $datesAvailable)
                        <x-alert type="warning" class="mt-4">{{ __('These dates are now fully booked by confirmed reservations, so this request can no longer be confirmed.') }}</x-alert>
                    @endif
                </x-card>

                @if ($reservation->isPending())
                    <x-card :title="__('Respond to this request')">
                        <div class="space-y-5">
                            <form method="POST" action="{{ route('host.reservations.confirm', $reservation) }}" class="space-y-3">
                                @csrf
                                @method('PATCH')
                                <x-textarea name="host_response" :label="__('Confirmation note (optional)')" :rows="3" maxlength="2000" placeholder="{{ __('e.g. See you on check-in day — the room will be ready.') }}" />
                                <x-button type="submit" class="w-full" :disabled="! $datesAvailable">{{ __('Confirm reservation') }}</x-button>
                            </form>

                            <form method="POST" action="{{ route('host.reservations.decline', $reservation) }}" class="space-y-3 border-t border-line/80 pt-5">
                                @csrf
                                @method('PATCH')
                                <x-textarea name="host_response" :label="__('Decline reason (optional)')" :rows="3" maxlength="2000" placeholder="{{ __('e.g. The room is reserved for that week already.') }}" />
                                <x-button type="submit" variant="danger" class="w-full">{{ __('Decline request') }}</x-button>
                            </form>
                        </div>
                    </x-card>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
