<x-layouts.app :title="__('Applicants for :role', ['role' => $vacancy->title])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('employer.vacancies.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to vacancies') }}
        </a>

        <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Employer') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Applicants') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Review candidates for :role and move the strongest applicants to your shortlist.', ['role' => $vacancy->title]) }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('employer.vacancies.edit', $vacancy)" variant="secondary">{{ __('Edit vacancy') }}</x-button>
                @if ($vacancy->isOpen())
                    <x-button :href="route('jobs.show', $vacancy)" variant="secondary">{{ __('View public role') }}</x-button>
                @endif
            </div>
        </header>

        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('Total applications') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $totalCount }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('New') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $newCount }}</p>
                <p class="mt-3 text-xs text-ink-muted">{{ __('Waiting for your first review.') }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('Shortlisted') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $shortlistedCount }}</p>
                <p class="mt-3 text-xs text-ink-muted">{{ __('Candidates you want to progress.') }}</p>
            </x-card>
        </div>

        <div class="mt-6">
            @if ($totalCount === 0)
                <x-empty-state :title="__('No applications yet')" :description="__('When students apply, their profile and generated resume will appear here for review.')">
                    <x-slot:action>
                        <x-button :href="route('employer.vacancies.edit', $vacancy)" variant="secondary">{{ __('Review vacancy') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @elseif (! $isUnlocked && empty($previewProfileIds))
                <x-card :title="__('Applicant records are locked')" :description="__('Unlock this vacancy to review applicant profiles, cover letters, and resumes.')">
                    <div class="flex flex-col gap-4 rounded-xl border border-line bg-panel-strong/40 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">{{ trans_choice(':count applicant is waiting for review.|:count applicants are waiting for review.', $totalCount) }}</p>
                            <p class="mt-1 text-sm leading-6 text-ink-muted">{{ __('You can see the applicant count now. Pay once to unlock every applicant record for this vacancy.') }}</p>
                        </div>

                        @if ($canUnlock)
                            <form method="POST" action="{{ route('employer.vacancies.candidates.unlock', $vacancy) }}" class="shrink-0 space-y-2">
                                @csrf
                                <x-button type="submit">{{ __('Unlock for :price', ['price' => $priceLabel]) }}</x-button>
                                <p class="text-center text-xs text-ink-muted">{{ __('Demo payment only.') }}</p>
                            </form>
                        @else
                            <x-badge variant="warning">{{ __('Vacancy closed') }}</x-badge>
                        @endif
                    </div>

                    @if (! $canUnlock)
                        <x-alert type="warning" class="mt-4">
                            {{ __('Applicant access can only be unlocked while the vacancy is open. Reopen it to unlock records.') }}
                        </x-alert>
                    @endif
                </x-card>
            @else
                @if (! $isUnlocked)
                    <x-card class="mb-6" :title="__('Unlock all applicant records')" :description="__('Preview applicants are shown for free. Unlock this vacancy to review every applicant record, update statuses, and download resumes.')">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-semibold text-ink">
                                {{ trans_choice(':count applicant shown for free.|:count applicants shown for free.', count($previewProfileIds)) }}
                                {{ trans_choice(':count applicant still locked.|:count applicants still locked.', $remainingLockedCount) }}
                            </p>

                            @if ($canUnlock)
                                <form method="POST" action="{{ route('employer.vacancies.candidates.unlock', $vacancy) }}" class="shrink-0 space-y-2">
                                    @csrf
                                    <x-button type="submit">{{ __('Unlock for :price', ['price' => $priceLabel]) }}</x-button>
                                    <p class="text-center text-xs text-ink-muted">{{ __('Demo payment only.') }}</p>
                                </form>
                            @else
                                <x-badge variant="warning">{{ __('Vacancy closed') }}</x-badge>
                            @endif
                        </div>
                    </x-card>
                @endif

                <x-table :headers="[__('Applicant'), __('Status'), __('Applied'), __('Actions')]">
                    @foreach ($applications as $application)
                        @php
                            $isPreview = ! $isUnlocked && in_array((int) $application->student_profile_id, $previewProfileIds, true);
                            $canAccess = $isUnlocked || $isPreview;
                        @endphp
                        <tr>
                            <td class="px-4 py-4">
                                @if ($canAccess)
                                    <div class="min-w-44">
                                        <a href="{{ route('employer.applications.show', $application) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $application->studentProfile->user->name }}</a>
                                        <p class="mt-1 text-xs text-ink-muted">{{ $application->studentProfile->headline ?: __('Student applicant') }}</p>
                                    </div>
                                @else
                                    <div class="min-w-44" aria-hidden="true">
                                        <span class="inline-block h-3 w-28 rounded bg-panel-strong blur-[3px]"></span>
                                        <span class="mt-1.5 block h-2.5 w-40 rounded bg-panel-strong/80 blur-[2px]"></span>
                                    </div>
                                    <span class="sr-only">{{ __('Locked applicant') }}</span>
                                @endif
                            </td>

                            <td class="px-4 py-4">
                                @if ($canAccess)
                                    <div class="flex flex-wrap gap-1.5">
                                        <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                                        @if ($isPreview)
                                            <x-badge variant="info">{{ __('Free preview') }}</x-badge>
                                        @endif
                                    </div>
                                @else
                                    <x-badge variant="neutral">{{ __('Locked') }}</x-badge>
                                @endif
                            </td>

                            <td class="px-4 py-4 text-ink-muted">
                                {{ $application->created_at->format('j M Y') }}
                            </td>

                            <td class="px-4 py-4">
                                @if ($canAccess)
                                    <x-button :href="route('employer.applications.show', $application)" variant="ghost">{{ __('Review') }}</x-button>
                                @else
                                    <span class="text-xs font-medium text-ink-muted">{{ __('Unlock to view') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$applications" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
