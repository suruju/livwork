<x-layouts.app :title="__('Scheduled interviews')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="violet">{{ __('Student') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Scheduled interviews') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('These are the roles you are scheduled to interview for. Open a conversation to confirm details or ask the employer a question.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('student.dashboard')" variant="secondary">{{ __('Dashboard') }}</x-button>
                <x-button :href="route('student.appointments.index')" variant="secondary">{{ __('Pending appointments') }}</x-button>
            </div>
        </header>

        <div class="mt-8">
            @if ($payments->isEmpty())
                <x-empty-state :title="__('No scheduled interviews yet')" :description="__('Once you schedule and pay the appointment deposit for a role, it will appear here with a chat option.')">
                    <x-slot:action>
                        <x-button :href="route('jobs.index')">{{ __('Browse jobs') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="space-y-4">
                    @foreach ($payments as $payment)
                        @php
                            $vacancy = $payment->vacancy;
                            $company = $vacancy?->company ?? $payment->company;
                            $location = collect([$vacancy?->city, $vacancy?->country])->filter()->join(', ');
                        @endphp

                        <article class="rounded-2xl border border-line bg-panel p-4 shadow-sm transition hover:border-brand-200 sm:p-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                                <div class="flex min-w-0 flex-1 items-center gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200" aria-hidden="true">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.073a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V14.15m16.5 0a2.25 2.25 0 0 1-2.25-2.25V6.75a2.25 2.25 0 0 0-2.25-2.25h-8.25a2.25 2.25 0 0 0-2.25 2.25v5.15m16.5 0a2.25 2.25 0 0 1-2.25 2.25H4.5a2.25 2.25 0 0 1-2.25-2.25m16.5 0v-.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v.75" /></svg>
                                    </span>

                                    <div class="min-w-0">
                                        @if ($vacancy)
                                            <a href="{{ route('jobs.show', $vacancy) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $vacancy->title }}</a>
                                        @else
                                            <p class="font-semibold text-ink">{{ __('Vacancy removed') }}</p>
                                        @endif
                                        <p class="mt-0.5 truncate text-sm text-ink-muted">{{ $company?->name ?? __('Employer') }}</p>

                                        @if ($location !== '')
                                            <p class="mt-1 inline-flex items-center gap-1 text-xs text-ink-muted">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                                {{ $location }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 sm:shrink-0">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200" aria-hidden="true">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                    </span>

                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold tracking-wide text-ink-muted uppercase">{{ __('Scheduled') }}</p>
                                        <p class="text-sm font-semibold text-ink">{{ $payment->scheduled_for?->format('j M Y, H:i') ?? __('To be confirmed') }}</p>
                                        @if ($payment->paid_at)
                                            <p class="mt-0.5 inline-flex items-center gap-1 text-xs text-ink-muted">
                                                <svg class="h-3.5 w-3.5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                                {{ __('Deposit paid') }} · {{ $payment->paid_at->format('j M Y') }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <x-badge variant="success">{{ __('Scheduled') }}</x-badge>

                                <div class="flex flex-wrap items-center gap-2">
                                    <x-button :href="route('student.appointments.chat', $payment)" variant="secondary">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m8-2a9 9 0 10-4.2 7.6L21 21l-1.1-3.8A8.96 8.96 0 0021 12z" /></svg>
                                        {{ __('Chat') }}
                                    </x-button>

                                    @if ($vacancy)
                                        <x-button :href="route('jobs.show', $vacancy)" variant="ghost">
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                            {{ __('View vacancy') }}
                                        </x-button>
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
        </div>
    </div>
</x-layouts.app>
