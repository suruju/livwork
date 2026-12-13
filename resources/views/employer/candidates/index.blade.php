<x-layouts.app :title="__('Candidates for :role', ['role' => $vacancy->title])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('employer.vacancies.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to vacancies') }}
        </a>

        <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Qualified candidates') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Candidates for :role', ['role' => $vacancy->title]) }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">
                    @if ($freePreviewLimit > 0)
                        {{ trans_choice('View :count qualified candidate for free, then unlock the full candidate and applicant records for this vacancy.|View :count qualified candidates for free, then unlock the full candidate and applicant records for this vacancy.', $freePreviewLimit) }}
                    @else
                        {{ __('Unlock the full candidate and applicant records for this vacancy.') }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('employer.vacancies.applicants.index', $vacancy)" variant="secondary">{{ trans_choice(':count applicant|:count applicants', $applicantCount) }}</x-button>
                <x-button :href="route('employer.vacancies.edit', $vacancy)" variant="secondary">{{ __('Edit vacancy') }}</x-button>

                @if ($isOpen)
                    <x-button :href="route('jobs.show', $vacancy)" variant="secondary">{{ __('View public role') }}</x-button>

                    <form method="POST" action="{{ route('employer.vacancies.candidates.refresh', $vacancy) }}">
                        @csrf
                        <x-button type="submit" variant="ghost">{{ __('Refresh candidates') }}</x-button>
                    </form>
                @endif
            </div>
        </header>

        @error('candidates')
            <div class="mt-6">
                <x-alert type="danger">{{ $message }}</x-alert>
            </div>
        @enderror

        @error('scheduled_for')
            <div class="mt-6">
                <x-alert type="danger">{{ $message }}</x-alert>
            </div>
        @enderror

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                @if (! $isOpen)
                    <x-alert type="warning" :title="__('Candidate access is closed')">
                        {{ __('You can view candidate profiles only while this vacancy is open. Reopen the vacancy to restore access.') }}
                    </x-alert>
                @elseif ($qualifiedCount === 0 && $shortlistedCount === 0)
                    <x-empty-state :title="__('No qualified candidates yet')" :description="__('Candidates scoring :threshold or higher will appear here. Refresh matches after updating the vacancy or waiting for student profiles to change.', ['threshold' => $threshold])">
                        <x-slot:action>
                            <form method="POST" action="{{ route('employer.vacancies.candidates.refresh', $vacancy) }}">
                                @csrf
                                <x-button type="submit">{{ __('Refresh candidates') }}</x-button>
                            </form>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    <div class="flex flex-wrap gap-2" aria-label="{{ __('Candidate views') }}">
                        <a
                            href="{{ route('employer.vacancies.candidates.index', ['vacancy' => $vacancy]) }}"
                            @class([
                                'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                                'bg-brand-600 text-white shadow-button' => $tab === 'all',
                                'border border-line bg-panel text-ink-muted hover:bg-panel-strong hover:text-ink' => $tab !== 'all',
                            ])
                            @if ($tab === 'all') aria-current="page" @endif
                        >
                            {{ __('All qualified') }}
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs',
                                'bg-white/15 text-white' => $tab === 'all',
                                'bg-panel-strong text-ink-muted' => $tab !== 'all',
                            ])>{{ number_format($qualifiedCount) }}</span>
                        </a>

                        <a
                            href="{{ route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'shortlisted']) }}"
                            @class([
                                'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                                'bg-violet-600 text-white shadow-button' => $tab === 'shortlisted',
                                'border border-line bg-panel text-ink-muted hover:bg-panel-strong hover:text-ink' => $tab !== 'shortlisted',
                            ])
                            @if ($tab === 'shortlisted') aria-current="page" @endif
                        >
                            {{ __('Shortlisted') }}
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs',
                                'bg-white/15 text-white' => $tab === 'shortlisted',
                                'bg-panel-strong text-ink-muted' => $tab !== 'shortlisted',
                            ])>{{ number_format($shortlistedCount) }}</span>
                        </a>

                        <a
                            href="{{ route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']) }}"
                            @class([
                                'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                                'bg-emerald-600 text-white shadow-button' => $tab === 'scheduled',
                                'border border-line bg-panel text-ink-muted hover:bg-panel-strong hover:text-ink' => $tab !== 'scheduled',
                            ])
                            @if ($tab === 'scheduled') aria-current="page" @endif
                        >
                            {{ __('Scheduled') }}
                            <span @class([
                                'rounded-full px-2 py-0.5 text-xs',
                                'bg-white/15 text-white' => $tab === 'scheduled',
                                'bg-panel-strong text-ink-muted' => $tab !== 'scheduled',
                            ])>{{ number_format($scheduledCount) }}</span>
                        </a>
                    </div>

                    @if ($tab === 'shortlisted' && $candidateMatches->isEmpty())
                        <x-empty-state :title="__('No shortlisted candidates yet')" :description="__('Open a qualified candidate and choose Short List Candidate to add them here.')">
                            <x-slot:action>
                                <x-button :href="route('employer.vacancies.candidates.index', ['vacancy' => $vacancy])" variant="secondary">{{ __('Browse qualified candidates') }}</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    @elseif ($tab === 'scheduled' && $candidateMatches->isEmpty())
                        <x-empty-state :title="__('No scheduled candidates yet')" :description="__('Candidates appear here once they have paid the appointment deposit and scheduled a meeting.')">
                            <x-slot:action>
                                <x-button :href="route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'shortlisted'])" variant="secondary">{{ __('View shortlisted') }}</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        @include('employer.candidates.partials.list', [
                            'candidateMatches' => $candidateMatches,
                            'previewProfileIds' => $previewProfileIds,
                            'appliedProfileIds' => $appliedProfileIds,
                            'applicationIdByProfile' => $applicationIdByProfile,
                            'shortlistedProfileIds' => $shortlistedProfileIds,
                            'scheduledPayments' => $scheduledPayments,
                            'isUnlocked' => $isUnlocked,
                            'remainingCandidateCount' => $remainingCandidateCount,
                            'freePreviewLimit' => $freePreviewLimit,
                            'threshold' => $threshold,
                            'tab' => $tab,
                        ])
                    @endif
                @endif
            </div>

            <aside class="space-y-6">
                <x-card tone="violet" :title="__('Schedule a meeting')" :description="__('Send request to admin to schedule a meeting with the shortlisted candidates.')">
                    @if (! $isOpen)
                        <p class="text-sm leading-6 text-violet-700">{{ __('Meeting requests are available while the vacancy is open.') }}</p>
                    @elseif ($shortlistedCount === 0)
                        <p class="text-sm leading-6 text-violet-700">{{ __('Shortlist at least one candidate to request a meeting.') }}</p>

                        <div class="mt-4">
                            <x-button type="button" variant="violet" class="w-full" disabled>{{ __('Schedule a Meeting') }}</x-button>
                        </div>
                    @else
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-violet-200 bg-white/70 px-4 py-3">
                            <span class="text-sm text-violet-700">{{ __('Shortlisted candidates') }}</span>
                            <span class="text-base font-semibold text-violet-800">{{ number_format($shortlistedCount) }}</span>
                        </div>

                        <div class="mt-4">
                            @if ($meetingRequest === null || $meetingRequest->isDeclined())
                                <form method="POST" action="{{ route('employer.vacancies.candidates.meeting', $vacancy) }}" class="space-y-3">
                                    @csrf
                                    <x-button type="submit" variant="violet" class="w-full">{{ __('Schedule a Meeting') }}</x-button>

                                    @if ($meetingRequest?->isDeclined())
                                        <p class="text-center text-xs leading-5 text-violet-700">{{ __('The previous request was declined. You can send a new request when ready.') }}</p>
                                    @endif
                                </form>
                            @elseif ($meetingRequest->isScheduled())
                                <x-badge variant="violet">{{ __('Meeting scheduled') }}</x-badge>

                                @if ($meetingRequest->scheduled_at)
                                    <p class="mt-2 text-xs text-violet-700">{{ __('Scheduled for :date', ['date' => $meetingRequest->scheduled_at->format('j M Y')]) }}</p>
                                @endif
                            @else
                                <x-badge variant="warning">{{ __('Meeting requested') }}</x-badge>
                                <p class="mt-2 text-xs leading-5 text-violet-700">{{ __('The admin will arrange a time and follow up.') }}</p>
                            @endif
                        </div>

                        <p class="mt-3 text-xs leading-5 text-violet-700">{{ __('This sends one request covering every shortlisted candidate on this vacancy.') }}</p>
                    @endif
                </x-card>

                <x-card :title="__('Candidate access')" :description="__('Qualified candidates are matched to this vacancy only.')">
                    <div class="rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                        <p class="text-sm text-ink-muted">{{ __('Qualified candidates') }}</p>
                        <p class="mt-1 text-3xl font-semibold tracking-tight text-ink">{{ number_format($qualifiedCount) }}</p>
                        <p class="mt-2 text-xs text-ink-muted">{{ __('Match score :threshold or higher.', ['threshold' => $threshold]) }}</p>
                    </div>

                    <div class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                        <span class="text-sm text-ink-muted">{{ __('Applicants') }}</span>
                        <span class="text-base font-semibold text-ink">{{ number_format($applicantCount) }}</span>
                    </div>

                    <div class="mt-5 space-y-4">
                        @if (! $isOpen)
                            <x-alert type="warning">
                                {{ __('Candidate access ends when a vacancy is closed or its deadline passes.') }}
                            </x-alert>
                        @elseif ($isUnlocked)
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm text-ink-muted">{{ __('Status') }}</span>
                                <x-badge variant="success">{{ __('Unlocked') }}</x-badge>
                            </div>

                            <div class="flex items-start justify-between gap-3 text-sm">
                                <span class="text-ink-muted">{{ __('Paid') }}</span>
                                <span class="text-right font-medium text-ink">{{ $unlockAmountLabel }}</span>
                            </div>

                            @if ($unlock?->paid_at)
                                <div class="flex items-start justify-between gap-3 text-sm">
                                    <span class="text-ink-muted">{{ __('Unlocked on') }}</span>
                                    <span class="text-right font-medium text-ink">{{ $unlock->paid_at->format('j M Y') }}</span>
                                </div>
                            @endif
                        @elseif ($qualifiedCount === 0 && $applicantCount === 0)
                            <p class="text-sm leading-6 text-ink-muted">{{ __('There is nothing to unlock yet. Refresh candidates to check for new matches.') }}</p>
                        @else
                            @if ($remainingCandidateCount === 0 && $qualifiedCount > 0)
                                <p class="text-sm leading-6 text-ink-muted">{{ __('You can already see every qualified candidate for this vacancy. Unlock to view applicant records.') }}</p>
                            @endif

                            <div class="flex items-start justify-between gap-3 text-sm">
                                <span class="text-ink-muted">{{ __('Unlock price') }}</span>
                                <span class="text-right font-semibold text-ink">{{ $priceLabel }}</span>
                            </div>

                            <form method="POST" action="{{ route('employer.vacancies.candidates.unlock', $vacancy) }}" class="space-y-3">
                                @csrf
                                <x-button type="submit" class="w-full">{{ __('Unlock candidates & applicants') }}</x-button>
                                <p class="text-center text-xs leading-5 text-ink-muted">{{ __('Demo payment only. No card will be charged.') }}</p>
                            </form>
                        @endif
                    </div>
                </x-card>

                <x-card :title="__('How access works')">
                    <ul class="space-y-3 text-sm text-ink-muted">
                        <li class="flex gap-3">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-400"></span>
                            <span>
                                @if ($freePreviewLimit > 0)
                                    {{ trans_choice('The admin allows :count qualified candidate to be viewed for free; all other profiles stay locked.|The admin allows :count qualified candidates to be viewed for free; all other profiles stay locked.', $freePreviewLimit) }}
                                @else
                                    {{ __('All qualified candidates are locked until you unlock this vacancy.') }}
                                @endif
                            </span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-400"></span>
                            <span>{{ __('Unlocking reveals the full qualified list and the applicant records for this vacancy only.') }}</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-400"></span>
                            <span>{{ __('Applicant resumes remain available after the vacancy closes once paid.') }}</span>
                        </li>
                    </ul>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
