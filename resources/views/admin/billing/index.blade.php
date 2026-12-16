<x-layouts.admin :title="__('Billing')" :heading="__('Billing & collected funds')">
    @if ($segment === 'vacancy')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card tone="emerald" :label="__('Collected funds')" :value="$mainCurrencyTotalLabel" :description="__('All-time paid unlocks in :currency', ['currency' => $mainCurrency])">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M3 6.5h14v7H3v-7ZM3 10h14M6 13h2" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="13.5" cy="8.5" r="1" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="sky" :label="__('Paid unlocks')" :value="number_format($paidCount)" :description="__('Employers who paid per vacancy')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M10 2.5 3.5 5.5v4c0 4 2.8 6.8 6.5 8 3.7-1.2 6.5-4 6.5-8v-4L10 2.5Z" stroke-linejoin="round" />
                    <path d="m7.5 9.5 1.8 1.8 3.4-3.6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="amber" :label="__('This month')" :value="$thisMonthTotalLabel" :description="__('Collected in :month', ['month' => now()->format('F Y')])">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="violet" :href="route('admin.settings.edit')" :label="__('Current price')" :value="$currentPriceLabel" :description="__('Per vacancy candidate unlock')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M3.5 9.5v-5a1 1 0 0 1 1-1h5l7 7a1 1 0 0 1 0 1.4l-4.6 4.6a1 1 0 0 1-1.4 0l-7-7Z" stroke-linejoin="round" />
                    <circle cx="7" cy="7" r="1.2" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card
            class="lg:col-span-2"
            :title="__('Collected funds by month')"
            :description="__(':currency · :range · :total collected', ['currency' => $chartCurrency, 'range' => $chartRangeLabel, 'total' => $chartTotalLabel])"
        >
            <x-line-chart
                :months="$chartMonths"
                :series="[
                    ['label' => __('Collected'), 'values' => $chartValues, 'total' => $chartTotalLabel],
                ]"
                :currency-symbol="config('livwork.currencies.'.$chartCurrency, $chartCurrency.' ')"
            />
        </x-card>

        <x-card :title="__('Funds by currency')" :description="__('Collected totals per currency. Mixed currencies are never combined.')">
            @if ($currencyTotals->isEmpty())
                <p class="text-sm text-ink-muted">{{ __('No paid unlocks have been recorded yet.') }}</p>
            @else
                <ul class="divide-y divide-line/70">
                    @foreach ($currencyTotals as $row)
                        <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink">{{ $row['currency'] }}</p>
                                <p class="mt-1 text-xs text-ink-muted">
                                    {{ __(':count paid unlock|:count paid unlocks', ['count' => number_format($row['payments_count'])]) }}
                                </p>
                            </div>

                            <p class="shrink-0 text-right text-sm font-semibold text-ink">
                                {{ $row['total_label'] }}
                                <span class="block text-xs font-normal text-ink-muted">{{ $row['currency'] }}</span>
                            </p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
    @else
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card tone="emerald" :label="__('Collected (net)')" :value="$jobseekerCollectedLabel" :description="__('Appointment deposits kept after refunds')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M3 6.5h14v7H3v-7ZM3 10h14M6 13h2" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="13.5" cy="8.5" r="1" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="sky" :label="__('Paid appointments')" :value="number_format($jobseekerPaidCount)" :description="__('Jobseekers who paid the deposit')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="amber" :label="__('Refunded')" :value="$jobseekerRefundedLabel" :description="trans_choice(':count jobseeker refunded|:count jobseekers refunded', $jobseekerRefundedCount)">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M4 10a6 6 0 1 0 1.76-4.24M4 4v4h4" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="violet" :href="route('admin.settings.edit')" :label="__('Current deposit')" :value="$appointmentDepositLabel" :description="__('Refundable: :amount', ['amount' => $appointmentRefundableLabel])">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M3.5 9.5v-5a1 1 0 0 1 1-1h5l7 7a1 1 0 0 1 0 1.4l-4.6 4.6a1 1 0 0 1-1.4 0l-7-7Z" stroke-linejoin="round" />
                    <circle cx="7" cy="7" r="1.2" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <x-card
        :title="__('Job seeker funds by month')"
        :description="__('Appointment deposits collected and refundable amounts refunded, last 12 months.')"
    >
        <x-line-chart
            :months="$jobseekerChartMonths"
            :series="[
                ['label' => __('Collected'), 'values' => $jobseekerChartCollected, 'total' => $jobseekerChartCollectedLabel],
                ['label' => __('Refunded'), 'values' => $jobseekerChartRefunded, 'total' => $jobseekerChartRefundedLabel],
            ]"
            :currency-symbol="config('livwork.currencies.'.$jobseekerChartCurrency, $jobseekerChartCurrency.' ')"
        />
    </x-card>
    @endif

    @if ($segment === 'vacancy')
    <x-card :title="__('Vacancy payments')" :description="__('Paid candidate unlocks by employers for each vacancy post.')">
        <form method="GET" action="{{ route('admin.billing.index') }}" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,10rem)_minmax(0,10rem)_auto] sm:items-end">
            <x-input name="search" :label="__('Search')" :value="$search" :placeholder="__('Company, vacancy, or reference')" />

            <x-select name="currency" :label="__('Currency')">
                <option value="all" @selected($currency === 'all')>{{ __('All currencies') }}</option>
                @foreach ($currencyOptions as $code)
                    <option value="{{ $code }}" @selected($currency === $code)>{{ $code }}</option>
                @endforeach
            </x-select>

            <x-select name="status" :label="__('Status')">
                <option value="paid" @selected($status === 'paid')>{{ __('Paid') }}</option>
                <option value="voided" @selected($status === 'voided')>{{ __('Voided') }}</option>
                <option value="all" @selected($status === 'all')>{{ __('All statuses') }}</option>
            </x-select>

            <div class="flex gap-2">
                <x-button type="submit">{{ __('Apply filters') }}</x-button>
                <x-button :href="route('admin.billing.index')" variant="secondary">{{ __('Reset') }}</x-button>
            </div>
        </form>

        <div class="mt-5">
            @if ($payments->isEmpty())
                <x-empty-state :title="__('No payments found')" :description="__('Paid candidate unlocks will appear here once employers unlock their vacancy candidates.')">
                    <x-slot:action>
                        <x-button :href="route('admin.billing.index')" variant="secondary">{{ __('Clear filters') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-table :headers="[__('Vacancy'), __('Employer'), __('Amount'), __('Paid'), __('Reference'), __('Actions')]">
                    @foreach ($payments as $payment)
                        <tr>
                            <td class="px-4 py-4">
                                <div class="min-w-44">
                                    <p class="font-semibold text-ink">{{ $payment->vacancy?->title ?? __('Vacancy removed') }}</p>
                                    @if ($payment->vacancy !== null)
                                        <p class="mt-1 text-xs text-ink-muted">{{ $payment->vacancy->city }}{{ $payment->vacancy->city && $payment->vacancy->country ? ', ' : '' }}{{ $payment->vacancy->country }}</p>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-4">
                                @if ($payment->company !== null)
                                    <div class="min-w-40">
                                        @if ($payment->company->user_id)
                                            <a href="{{ route('admin.users.show', $payment->company->user_id) }}" class="font-medium text-ink transition hover:text-brand-700">{{ $payment->company->name }}</a>
                                        @else
                                            <span class="font-medium text-ink">{{ $payment->company->name }}</span>
                                        @endif

                                        @if ($payment->company->user !== null)
                                            <p class="mt-1 truncate text-xs text-ink-muted">{{ $payment->company->user->email }}</p>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </td>

                            <td class="px-4 py-4">
                                <p class="font-semibold text-ink">{{ $formatAmount($payment->amount, $payment->currency) }}</p>
                                <p class="mt-1 text-xs text-ink-muted">{{ $payment->currency }}</p>
                            </td>

                            <td class="px-4 py-4 text-ink-muted">{{ $payment->paid_at?->format('j M Y') ?? '—' }}</td>

                            <td class="px-4 py-4">
                                @if ($payment->payment_reference)
                                    <code class="rounded bg-panel-strong px-2 py-1 text-xs text-ink-muted">{{ $payment->payment_reference }}</code>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif

                                @if ($payment->status === \App\Enums\VacancyUnlockStatus::Cancelled)
                                    <div class="mt-2">
                                        <x-badge variant="neutral">{{ __('Voided') }}</x-badge>
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-4">
                                @if ($payment->isPaid())
                                    <form
                                        method="POST"
                                        action="{{ route('admin.billing.void', $payment) }}"
                                        onsubmit="return confirm(@js(__('Void this payment? The employer will lose unlocked access to this vacancy.')))"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="danger">{{ __('Void payment') }}</x-button>
                                    </form>
                                @else
                                    <form
                                        method="POST"
                                        action="{{ route('admin.billing.restore', $payment) }}"
                                        onsubmit="return confirm(@js(__('Restore this payment? The employer will regain access to this vacancy.')))"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <x-button type="submit" variant="secondary">{{ __('Mark as paid') }}</x-button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$payments" />
                </div>
            @endif
        </div>
    </x-card>
    @else
    <x-card :title="__('Job seeker payments')" :description="__('Appointment deposits paid by jobseekers. The employer marks each candidate Pending, Hired, or Denied after the interview; refund the refundable portion for denied candidates. Hired and already-refunded rows cannot be refunded.')">
        <form method="GET" action="{{ route('admin.billing.index') }}" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,12rem)_auto] sm:items-end">
            <input type="hidden" name="segment" value="jobseeker">
            <x-input name="search" :label="__('Search')" :value="$search" :placeholder="__('Candidate, vacancy, employer, or reference')" />

            <x-select name="status" :label="__('Status')">
                <option value="paid" @selected($status === 'paid')>{{ __('Paid') }}</option>
                <option value="refunded" @selected($status === 'refunded')>{{ __('Refunded') }}</option>
                <option value="forfeited" @selected($status === 'forfeited')>{{ __('Hired / kept') }}</option>
                <option value="pending" @selected($status === 'pending')>{{ __('Pending') }}</option>
                <option value="all" @selected($status === 'all')>{{ __('All statuses') }}</option>
            </x-select>

            <div class="flex gap-2">
                <x-button type="submit">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M3 4.5h14l-5.5 6v4.5l-3 1.8v-6.3L3 4.5Z" stroke-linejoin="round" />
                    </svg>
                    {{ __('Apply filters') }}
                </x-button>
                <x-button :href="route('admin.billing.index', ['segment' => 'jobseeker'])" variant="secondary">{{ __('Reset') }}</x-button>
            </div>
        </form>

        <div class="mt-5">
            @if ($jobseekerPayments->isEmpty())
                <x-empty-state :title="__('No jobseeker payments found')" :description="__('Appointment deposits paid by jobseekers will appear here.')">
                    <x-slot:action>
                        <x-button :href="route('admin.billing.index', ['segment' => 'jobseeker'])" variant="secondary">{{ __('Clear filters') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="space-y-4">
                    @foreach ($jobseekerPayments as $payment)
                        @php
                            $reference = $payment->refund_reference ?? $payment->gateway_reference ?? $payment->prn;
                            $candidateName = $payment->user?->name ?? __('Candidate removed');
                            $candidateInitials = collect(explode(' ', $candidateName))
                                ->filter(fn (string $part): bool => $part !== '')
                                ->take(2)
                                ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
                                ->implode('');
                            $cardTone = match ($payment->status) {
                                \App\Enums\AppointmentPaymentStatus::Paid => 'border-violet-200 bg-violet-50/60',
                                \App\Enums\AppointmentPaymentStatus::Forfeited => 'border-emerald-200 bg-emerald-50/60',
                                \App\Enums\AppointmentPaymentStatus::RefundedPartial => 'border-sky-200 bg-sky-50/60',
                                \App\Enums\AppointmentPaymentStatus::Pending => 'border-amber-200 bg-amber-50/60',
                                default => 'border-line bg-panel-strong/40',
                            };
                            $avatarTone = match ($payment->status) {
                                \App\Enums\AppointmentPaymentStatus::Paid => 'bg-violet-100 text-violet-700 ring-violet-200',
                                \App\Enums\AppointmentPaymentStatus::Forfeited => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                                \App\Enums\AppointmentPaymentStatus::RefundedPartial => 'bg-sky-100 text-sky-700 ring-sky-200',
                                \App\Enums\AppointmentPaymentStatus::Pending => 'bg-amber-100 text-amber-700 ring-amber-200',
                                default => 'bg-panel-strong text-ink-muted ring-line',
                            };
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
                                                    <path d="M3 5.5h14v9H3v-9ZM3.5 6.5 10 11l6.5-4.5" stroke-linejoin="round" />
                                                </svg>
                                                <span class="truncate">{{ $payment->user->email }}</span>
                                            </span>
                                        @endif
                                    </p>
                                </div>

                                <div class="shrink-0 sm:text-right">
                                    <p class="text-[11px] font-semibold tracking-[0.16em] text-ink-muted uppercase">{{ __('Deposit') }}</p>
                                    <p class="mt-0.5 text-lg leading-tight font-semibold text-ink">{{ $payment->amountLabel() }}</p>
                                    <p class="mt-0.5 text-xs text-ink-muted">{{ __(':amount refundable', ['amount' => $payment->refundableLabel()]) }}</p>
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
                                @if ($payment->refunded_at)
                                    <p class="inline-flex items-center gap-1.5 text-sm font-medium text-sky-700">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M4 10a6 6 0 1 0 1.76-4.24M4 4v4h4" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        {{ __('Refunded :date', ['date' => $payment->refunded_at->format('j M Y')]) }}
                                    </p>
                                @else
                                    <span></span>
                                @endif

                                @if ($payment->isPaid() && $payment->interview_status !== 'hired')
                                    <form
                                        method="POST"
                                        action="{{ route('admin.billing.appointments.refund', $payment) }}"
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
                    <x-pagination :paginator="$jobseekerPayments" />
                </div>
            @endif
        </div>
    </x-card>
    @endif
</x-layouts.admin>
