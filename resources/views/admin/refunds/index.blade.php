<x-layouts.admin :title="__('Refunds')" :heading="__('Refunds')">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card tone="amber" :href="route('admin.refunds.index', ['segment' => 'pending'])" :label="__('Pending refunds')" :value="number_format($pendingCount)" :description="trans_choice(':count jobseeker denied|:count jobseekers denied', $pendingCount)">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M10 2.5a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15ZM10 6v4.5l3 1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="amber" :href="route('admin.refunds.index', ['segment' => 'pending'])" :label="__('Awaiting refund')" :value="$pendingTotalLabel" :description="__('Refundable portions of pending refunds')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M3 6.5h14v7H3v-7ZM3 10h14M6 13h2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="sky" :href="route('admin.refunds.index', ['segment' => 'refunded'])" :label="__('Refunded')" :value="number_format($refundedCount)" :description="trans_choice(':count jobseeker refunded|:count jobseekers refunded', $refundedCount)">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M4 10a6 6 0 1 0 1.76-4.24M4 4v4h4" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="sky" :href="route('admin.refunds.index', ['segment' => 'refunded'])" :label="__('Total refunded')" :value="$refundedTotalLabel" :description="__('Refundable portions already returned')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M3 6.5h14v7H3v-7ZM3 10h14M6 13h2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <x-card
        :title="$segment === 'pending' ? __('Pending refunds') : __('Refunded')"
        :description="$segment === 'pending'
            ? __('Jobseekers denied by the employer whose refundable deposit portion is still to be refunded. Refund each candidate to return their refundable amount.')
            : __('Jobseekers whose refundable deposit portion has been refunded.')"
    >
        <form method="GET" action="{{ route('admin.refunds.index') }}" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <input type="hidden" name="segment" value="{{ $segment }}">
            <x-input name="search" :label="__('Search')" :value="$search" :placeholder="__('Candidate, vacancy, employer, or reference')" />

            <div class="flex gap-2">
                <x-button type="submit">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M3 4.5h14l-5.5 6v4.5l-3 1.8v-6.3L3 4.5Z" stroke-linejoin="round" />
                    </svg>
                    {{ __('Apply filters') }}
                </x-button>
                <x-button :href="route('admin.refunds.index', ['segment' => $segment])" variant="secondary">{{ __('Reset') }}</x-button>
            </div>
        </form>

        <div class="mt-5">
            @if ($payments->isEmpty())
                <x-empty-state
                    :title="$segment === 'pending' ? __('No pending refunds') : __('No refunds yet')"
                    :description="$segment === 'pending'
                        ? __('Denied jobseekers awaiting a deposit refund will appear here.')
                        : __('Jobseekers whose deposit refund has been processed will appear here.')"
                >
                    <x-slot:action>
                        <x-button :href="route('admin.refunds.index', ['segment' => $segment])" variant="secondary">{{ __('Clear filters') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="space-y-4">
                    @foreach ($payments as $payment)
                        @php
                            $reference = $payment->refund_reference ?? $payment->gateway_reference ?? $payment->prn;
                            $candidateName = $payment->user?->name ?? __('Candidate removed');
                            $candidateInitials = collect(explode(' ', $candidateName))
                                ->filter(fn (string $part): bool => $part !== '')
                                ->take(2)
                                ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
                                ->implode('');
                            $cardTone = $segment === 'pending'
                                ? 'border-amber-200 bg-amber-50/60'
                                : 'border-sky-200 bg-sky-50/60';
                            $avatarTone = $segment === 'pending'
                                ? 'bg-amber-100 text-amber-700 ring-amber-200'
                                : 'bg-sky-100 text-sky-700 ring-sky-200';
                        @endphp

                        <article @class([
                            'rounded-2xl border p-4 shadow-sm transition hover:border-brand-200 sm:p-5',
                            $cardTone,
                        ])>
                            <div class="flex flex-wrap items-start gap-4">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full text-sm font-bold ring-1 ring-inset {{ $avatarTone }}" aria-hidden="true">
                                    {{ $candidateInitials }}
                                </span>

                                <div class="min-w-0 flex-1 basis-72">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($payment->user_id)
                                            <a href="{{ route('admin.users.show', $payment->user_id) }}" class="rounded-lg font-semibold text-ink transition hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">{{ $candidateName }}</a>
                                        @else
                                            <p class="font-semibold text-ink">{{ $candidateName }}</p>
                                        @endif

                                        <x-badge :variant="$payment->status->badgeVariant()">{{ $payment->status->label() }}</x-badge>
                                        <x-badge :variant="$payment->interview_status === 'hired' ? 'success' : ($payment->interview_status === 'denied' ? 'danger' : 'warning')">{{ $payment->interviewStatusLabel() }}</x-badge>
                                    </div>

                                    <p class="mt-2 flex items-center gap-1.5 text-sm font-medium text-ink">
                                        <svg class="h-4 w-4 shrink-0 text-ink-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M3 8.5h14v7H3v-7ZM3 8.5 5 4.5h10l2 4M7.5 8.5v2.8h2.8V8.5" stroke-linejoin="round" />
                                        </svg>
                                        <span class="truncate">{{ $payment->vacancy?->title ?? __('Vacancy removed') }}</span>
                                    </p>

                                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                <path d="M3.5 16.5v-9l4-3 4 3v9M11.5 16.5v-11h5v11M2 16.5h16" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                            {{ $payment->company?->name ?? __('Employer removed') }}
                                        </span>

                                        @if ($payment->vacancy?->city)
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                    <path d="M10 17.5s5.5-4.7 5.5-9a5.5 5.5 0 1 0-11 0c0 4.3 5.5 9 5.5 9Z" />
                                                    <circle cx="10" cy="8.5" r="1.8" />
                                                </svg>
                                                {{ $payment->vacancy->city }}{{ $payment->vacancy->country ? ', '.$payment->vacancy->country : '' }}
                                            </span>
                                        @endif

                                        @if ($payment->user?->email)
                                            <span class="inline-flex max-w-full items-center gap-1.5">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                    <path d="M3 5.5h14v9H3v-9ZM3.5 6.5 10 11l6.5-4.5" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                                <span class="truncate">{{ $payment->user->email }}</span>
                                            </span>
                                        @endif
                                    </p>
                                </div>

                                <div class="shrink-0 sm:text-right">
                                    <p class="text-[11px] font-semibold tracking-[0.16em] text-ink-muted uppercase">{{ $segment === 'pending' ? __('Refundable') : __('Refunded') }}</p>
                                    <p class="mt-0.5 text-lg leading-tight font-semibold text-ink">{{ $payment->refundableLabel() }}</p>
                                    <p class="mt-0.5 text-xs text-ink-muted">{{ __(':amount deposit', ['amount' => $payment->amountLabel()]) }}</p>
                                </div>
                            </div>

                            <div class="mt-4 grid gap-3 border-t border-line/70 pt-4 sm:grid-cols-2 xl:grid-cols-4">
                                <div>
                                    <p class="flex items-center gap-1.5 text-[11px] font-semibold tracking-[0.16em] text-ink-muted uppercase">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        {{ __('Appointment') }}
                                    </p>
                                    <p class="mt-1 text-sm text-ink">{{ $payment->scheduled_for?->format('j M Y, H:i') ?? '—' }}</p>
                                </div>

                                <div>
                                    <p class="flex items-center gap-1.5 text-[11px] font-semibold tracking-[0.16em] text-ink-muted uppercase">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M10 2.5a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15ZM10 6v4.5l3 1.8" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        {{ __('Paid') }}
                                    </p>
                                    <p class="mt-1 text-sm text-ink">{{ $payment->paid_at?->format('j M Y') ?? '—' }}</p>
                                </div>

                                <div>
                                    <p class="flex items-center gap-1.5 text-[11px] font-semibold tracking-[0.16em] text-ink-muted uppercase">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M3 6.5h14v7H3v-7ZM3 10h14M6 13h2" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        {{ __('Gateway') }}
                                    </p>
                                    <p class="mt-1 text-sm text-ink">{{ $payment->gateway === 'fonepay' ? __('Fonepay') : __('PayPal') }} · {{ $payment->gateway_mode }}</p>
                                </div>

                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold tracking-[0.16em] text-ink-muted uppercase">{{ __('Reference') }}</p>
                                    @if ($reference)
                                        <code class="mt-1 inline-block max-w-full truncate rounded bg-panel px-2 py-1 text-xs text-ink-muted ring-1 ring-line">{{ $reference }}</code>
                                    @else
                                        <p class="mt-1 text-sm text-ink">—</p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line/70 pt-4">
                                @if ($segment === 'refunded' && $payment->refunded_at)
                                    <p class="inline-flex items-center gap-1.5 text-sm font-medium text-sky-700">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M4 10a6 6 0 1 0 1.76-4.24M4 4v4h4" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        {{ __('Refunded :date', ['date' => $payment->refunded_at->format('j M Y')]) }}
                                    </p>
                                @else
                                    <span class="text-xs text-ink-muted">{{ __('Denied by employer — refundable portion awaiting refund.') }}</span>
                                @endif

                                @if ($segment === 'pending')
                                    <form
                                        method="POST"
                                        action="{{ route('admin.refunds.refund', $payment) }}"
                                        onsubmit="return confirm(@js(__('Refund :amount to :name? Use this when the candidate attended but the employer did not select them.', ['amount' => $payment->refundableLabel(), 'name' => $payment->user?->name ?? __('the jobseeker')])) )"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        @if ($payment->gateway === 'fonepay' && $payment->gateway_mode !== 'demo')
                                            <label class="mb-2 flex items-start gap-2 text-xs text-ink-muted">
                                                <input type="checkbox" name="external_confirmation" value="1" required class="mt-0.5 h-4 w-4 rounded border-line bg-panel text-brand-600 focus:ring-brand-500/20">
                                                <span>{{ __('I confirm this amount was returned via the Fonepay portal.') }}</span>
                                            </label>
                                        @endif
                                        <x-button type="submit" variant="danger">{{ __('Refund :amount', ['amount' => $payment->refundableLabel()]) }}</x-button>
                                    </form>
                                @else
                                    <span class="text-xs text-ink-muted">—</span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-6">
                    <x-pagination :paginator="$payments" />
                </div>
            @endif
        </div>
    </x-card>
</x-layouts.admin>
