<x-layouts.admin :title="__('Reservation payments')" :heading="__('Reservation payments')">
    <div class="space-y-6">
        <x-card :title="__('Protected reservation payments')" :description="__('Deposits held by the platform. Release to the owner only after the student confirms arrival; refund the student when a stay falls through or is disputed in their favour.')">
            <form method="GET" action="{{ route('admin.accommodation-payments.index') }}" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                <x-select name="status" :label="__('Status')">
                    <option value="">{{ __('Needs attention (held / confirmed / arrival / disputed)') }}</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($status === $statusOption->value)>{{ $statusOption->label() }}</option>
                    @endforeach
                </x-select>
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
            </form>

            @if ($payments->isEmpty())
                <x-empty-state :title="__('No reservation payments')" :description="__('Held protection deposits will appear here once students reserve eligible homes.')" class="mt-6" />
            @else
                <div class="mt-6 space-y-3">
                    @foreach ($payments as $payment)
                        @php $reservation = $payment->reservation; @endphp
                        <article class="rounded-2xl border border-line bg-panel p-5 shadow-sm">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-ink">{{ $reservation?->property?->title ?? __('A home') }}</span>
                                        <x-badge :variant="$payment->status->badgeVariant()">{{ $payment->status->label() }}</x-badge>
                                        <x-badge variant="violet">{{ __('Protected reservation') }}</x-badge>
                                    </div>
                                    <p class="mt-1 text-sm text-ink-muted">
                                        {{ __(':student · hosted by :host', ['student' => $reservation?->studentProfile?->user?->name ?? $payment->user?->name ?? '—', 'host' => $reservation?->property?->hostProfile?->user?->name ?? '—']) }}
                                    </p>
                                    <p class="mt-1 text-xs text-ink-muted">
                                        {{ __(':from to :to', ['from' => $reservation?->check_in?->format('j M Y') ?? '—', 'to' => $reservation?->check_out?->format('j M Y') ?? '—']) }}
                                        · {{ __('Held :amount (owner release :release, student remainder :remainder)', ['amount' => $payment->amountLabel(), 'release' => $payment->hostReleaseLabel(), 'remainder' => $payment->currency.' '.number_format($payment->studentRemainderMinor() / 100, 2)]) }}
                                        · {{ $payment->gateway ?? '—' }} ({{ $payment->gateway_mode ?? '—' }})
                                    </p>
                                    @if ($payment->released_at)
                                        <p class="mt-1 text-xs text-ink-muted">{{ __('Released :date by :by', ['date' => $payment->released_at->format('j M Y'), 'by' => $payment->releasedBy?->email ?? '—']) }}</p>
                                    @endif
                                    @if ($payment->refunded_at)
                                        <p class="mt-1 text-xs text-ink-muted">{{ __('Refunded :date by :by · :ref', ['date' => $payment->refunded_at->format('j M Y'), 'by' => $payment->refundedBy?->email ?? '—', 'ref' => $payment->refund_reference ?? '—']) }}</p>
                                    @endif
                                </div>

                                <div class="flex flex-col gap-3">
                                    @if (in_array($payment->status, [\App\Enums\AccommodationReservationPaymentStatus::ArrivalReported, \App\Enums\AccommodationReservationPaymentStatus::Disputed], true))
                                        <form method="POST" action="{{ route('admin.accommodation-payments.release', $payment) }}" class="space-y-2" onsubmit="return confirm(@js(__('Release :amount to the property owner for :title?', ['amount' => $payment->hostReleaseLabel(), 'title' => $reservation?->property?->title ?? __('this home')])) )">
                                            @csrf
                                            @method('PATCH')
                                            @if ($payment->gateway_mode !== 'demo')
                                                <label class="flex items-start gap-2 text-xs text-ink-muted">
                                                    <input type="checkbox" name="external_confirmation" value="1" required class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                                                    <span>{{ __('I confirm the owner release was paid outside the gateway.') }}</span>
                                                </label>
                                            @endif
                                            <x-button type="submit" class="w-full">{{ __('Release to owner') }}</x-button>
                                        </form>
                                    @endif

                                    @if (in_array($payment->status, [\App\Enums\AccommodationReservationPaymentStatus::Held, \App\Enums\AccommodationReservationPaymentStatus::Confirmed, \App\Enums\AccommodationReservationPaymentStatus::ArrivalReported, \App\Enums\AccommodationReservationPaymentStatus::Disputed], true))
                                        <form method="POST" action="{{ route('admin.accommodation-payments.refund', $payment) }}" class="space-y-2" onsubmit="return confirm(@js(__('Refund :amount to the student?', ['amount' => $payment->amountLabel()])) )">
                                            @csrf
                                            @method('PATCH')
                                            @if ($payment->gateway === 'fonepay' && $payment->gateway_mode !== 'demo')
                                                <label class="flex items-start gap-2 text-xs text-ink-muted">
                                                    <input type="checkbox" name="external_confirmation" value="1" required class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                                                    <span>{{ __('I confirm this amount was returned via the Fonepay portal.') }}</span>
                                                </label>
                                            @endif
                                            <x-button type="submit" variant="danger" class="w-full">{{ __('Refund student') }}</x-button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">
                    <x-pagination :paginator="$payments" />
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.admin>
