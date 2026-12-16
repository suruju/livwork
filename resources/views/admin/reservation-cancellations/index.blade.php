<x-layouts.admin :title="__('Cancellation requests')" :heading="__('Cancellation requests')">
    <div class="space-y-6">
        <x-card :title="__('Owner-requested cancellations')" :description="__('Property owners ask an admin to cancel a confirmed reservation (for example because the seeker can no longer come). Confirm the reason with the seeker, then cancel — the Reserved badge drops from the listing once cancelled.')">
            @if ($reservations->isEmpty())
                <x-empty-state :title="__('No cancellation requests')" :description="__('Owner cancellation requests needing review will appear here.')" />
            @else
                <div class="space-y-3">
                    @foreach ($reservations as $reservation)
                        <article class="rounded-2xl border border-line bg-panel p-5 shadow-sm">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-ink">{{ $reservation->property?->title ?? __('A home') }}</span>
                                        <x-badge :variant="$reservation->cancellation_request_status->badgeVariant()">{{ $reservation->cancellation_request_status->label() }}</x-badge>
                                        @if ($reservation->property)
                                            <x-badge variant="danger">{{ __('Reserved') }}</x-badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm text-ink-muted">
                                        {{ __('Seeker :student · owner :host', ['student' => $reservation->studentProfile?->user?->name ?? '—', 'host' => $reservation->property?->hostProfile?->user?->name ?? '—']) }}
                                        · {{ __(':from to :to', ['from' => $reservation->check_in->format('j M Y'), 'to' => $reservation->check_out->format('j M Y')]) }}
                                    </p>
                                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-ink-muted">{{ $reservation->cancellation_reason }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ __('Requested :date by :by', ['date' => $reservation->cancellation_requested_at?->format('j M Y H:i') ?? '—', 'by' => $reservation->requestedCancellationBy?->email ?? '—']) }}
                                        @if ($reservation->payment)
                                            · {{ __('Protection :amount (:status)', ['amount' => $reservation->payment->amountLabel(), 'status' => $reservation->payment->status->label()]) }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 space-y-4 border-t border-line/80 pt-4">
                                @if ($reservation->cancellation_request_status === \App\Enums\ReservationCancellationRequestStatus::PendingAdminReview)
                                    <form method="POST" action="{{ route('admin.reservation-cancellations.request-confirmation', $reservation) }}" class="flex flex-wrap items-end gap-3">
                                        @csrf
                                        @method('PATCH')
                                        <x-textarea name="cancellation_admin_note" :label="__('Admin note (optional)')" :rows="2" maxlength="2000" class="min-w-64 flex-1" />
                                        <x-button type="submit">{{ __('Ask seeker to confirm') }}</x-button>
                                    </form>
                                @endif

                                @if ($reservation->cancellation_request_status === \App\Enums\ReservationCancellationRequestStatus::PendingSeekerConfirmation)
                                    <form method="POST" action="{{ route('admin.reservation-cancellations.confirm-cancellation', $reservation) }}" class="flex flex-wrap items-end gap-3" onsubmit="return confirm(@js(__('Cancel this confirmed reservation and remove the Reserved status from :title?', ['title' => $reservation->property?->title ?? __('this home')])) )">
                                        @csrf
                                        @method('PATCH')
                                        <label class="flex items-start gap-2 text-sm text-ink">
                                            <input type="checkbox" name="external_confirmation" value="1" required class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                                            <span>{{ __('I have confirmed the cancellation reason with the seeker.') }}</span>
                                        </label>
                                        <x-textarea name="cancellation_admin_note" :label="__('Admin note (optional)')" :rows="2" maxlength="2000" class="min-w-64 flex-1" />
                                        <x-button type="submit" variant="danger">{{ __('Cancel reservation and remove Reserved') }}</x-button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('admin.reservation-cancellations.reject', $reservation) }}" class="flex flex-wrap items-end gap-3" onsubmit="return confirm(@js(__('Reject this cancellation request? The reservation stays confirmed.')) )">
                                    @csrf
                                    @method('PATCH')
                                    <x-textarea name="cancellation_admin_note" :label="__('Rejection note for the owner (optional)')" :rows="2" maxlength="2000" class="min-w-64 flex-1" />
                                    <x-button type="submit" variant="secondary">{{ __('Reject request') }}</x-button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">
                    <x-pagination :paginator="$reservations" />
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.admin>
