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
                @if ($reservation->cancellation_request_status === \App\Enums\ReservationCancellationRequestStatus::PendingSeekerConfirmation)
                    <x-card :title="__('Cancellation confirmation needed')">
                        <x-alert type="warning">
                            {{ __('The property owner asked an admin to cancel your confirmed reservation. Reason given: :reason', ['reason' => $reservation->cancellation_reason ?? '—']) }}
                        </x-alert>
                        <p class="mt-3 text-sm leading-6 text-ink-muted">{{ __('If you agree, confirm the cancellation — your protection deposit will be refunded in full and the Reserved status will be removed from the home. If you do not agree, reject it and your reservation stays confirmed.') }}</p>
                        <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                            <form method="POST" action="{{ route('student.accommodation-reservations.cancellation-confirm', $reservation) }}">
                                @csrf
                                <x-button type="submit" variant="danger" onclick="return confirm('{{ __('Confirm cancellation of this reservation?') }}')">{{ __('Confirm cancellation') }}</x-button>
                            </form>
                            <form method="POST" action="{{ route('student.accommodation-reservations.cancellation-reject', $reservation) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" onclick="return confirm('{{ __('Reject this cancellation? Your reservation will stay confirmed.') }}')">{{ __('Reject cancellation') }}</x-button>
                            </form>
                        </div>
                    </x-card>
                @elseif ($reservation->cancellation_request_status === \App\Enums\ReservationCancellationRequestStatus::PendingAdminReview)
                    <x-alert type="info">{{ __('The property owner requested a cancellation and an admin is reviewing it. Your reservation is still confirmed.') }}</x-alert>
                @endif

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

                @if ($reservation->payment)
                    <x-card :title="__('Protection deposit')">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-ink-muted">{{ __('Status') }}</span>
                            <x-badge :variant="$reservation->payment->status->badgeVariant()">{{ $reservation->payment->status->label() }}</x-badge>
                        </div>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Protection amount') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->payment->amountLabel() }}</dd></div>
                            <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Released to owner on arrival') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->payment->hostReleaseLabel() }}</dd></div>
                            <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Refunded to you on release') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->payment->currency.' '.number_format($reservation->payment->studentRemainderMinor() / 100, 2) }}</dd></div>
                            @if ($reservation->payment->paid_at)
                                <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Paid') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->payment->paid_at->format('j M Y') }}</dd></div>
                            @endif
                            @if ($reservation->payment->arrived_at)
                                <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Arrival confirmed') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->payment->arrived_at->format('j M Y') }}</dd></div>
                            @endif
                            @if ($reservation->payment->released_at)
                                <div class="flex items-start justify-between gap-4"><dt class="text-ink-muted">{{ __('Released to owner') }}</dt><dd class="text-right font-medium text-ink">{{ $reservation->payment->released_at->format('j M Y') }}</dd></div>
                            @endif
                        </dl>

                        @if ($reservation->payment->isPendingCheckout() && $reservation->payment->checkout_url)
                            <div class="mt-5 border-t border-line/80 pt-5">
                                <x-button :href="$reservation->payment->checkout_url" class="w-full">{{ __('Complete payment') }}</x-button>
                            </div>
                        @endif

                        @if ($reservation->isConfirmed() && $reservation->payment->status === \App\Enums\AccommodationReservationPaymentStatus::Confirmed)
                            <div class="mt-5 space-y-3 border-t border-line/80 pt-5">
                                <form method="POST" action="{{ route('student.accommodation-reservations.arrive', $reservation) }}">
                                    @csrf
                                    <x-button type="submit" class="w-full" onclick="return confirm('{{ __('Confirm you have arrived and the home matches this listing?') }}')">{{ __('I have arrived — home matches') }}</x-button>
                                </form>
                                <form method="POST" action="{{ route('student.accommodation-reservations.mismatch', $reservation) }}">
                                    @csrf
                                    <x-button type="submit" variant="danger" class="w-full" onclick="return confirm('{{ __('Report a problem with this home? The protection amount will be frozen for admin review.') }}')">{{ __('Report a problem') }}</x-button>
                                </form>
                            </div>
                        @endif
                    </x-card>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
