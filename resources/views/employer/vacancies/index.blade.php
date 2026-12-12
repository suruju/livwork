<x-layouts.app :title="__('Vacancies')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Employer') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Vacancies') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Create roles, publish them to the job board, and close applications when you have enough candidates.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('employer.dashboard')" variant="secondary">{{ __('Dashboard') }}</x-button>
                <x-button :href="route('employer.company.edit')" variant="secondary">{{ __('Company profile') }}</x-button>
                <x-button :href="route('employer.vacancies.create')">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    {{ __('Post a vacancy') }}
                </x-button>
            </div>
        </header>

        @if (! $company->description)
            <div class="mt-6">
                <x-alert type="info" :title="__('Finish your company profile')">
                    {{ __('A short company description helps students trust your role before they apply.') }}
                    <a href="{{ route('employer.company.edit') }}" class="font-semibold underline underline-offset-4">{{ __('Add company details') }}</a>
                </x-alert>
            </div>
        @endif

        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('Active roles')" :value="$activeCount" :description="__('Published and still accepting candidates.')">
                <x-slot:icon>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="7.5" width="18" height="12" rx="2" /><path stroke-linecap="round" stroke-linejoin="round" d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3 13h18" /></svg>
                </x-slot:icon>
            </x-stat-card>

            <x-stat-card :label="__('Drafts')" :value="$draftCount" :description="__('Saved but not visible to students yet.')">
                <x-slot:icon>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9z" /></svg>
                </x-slot:icon>
            </x-stat-card>

            <x-stat-card :label="__('Closed')" :value="$closedCount" :description="__('No longer accepting applications.')">
                <x-slot:icon>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                </x-slot:icon>
            </x-stat-card>
        </div>

        <div class="mt-6">
            @if ($vacancies->isEmpty())
                <x-empty-state :title="__('No vacancies yet')" :description="__('Create your first role, save it as a draft, then publish it when it is ready.')">
                    <x-slot:action>
                        <x-button :href="route('employer.vacancies.create')">{{ __('Post a vacancy') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="space-y-4">
                    @foreach ($vacancies as $vacancy)
                        <article class="rounded-2xl border border-line bg-panel p-4 shadow-sm transition hover:border-brand-200 sm:p-5">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-200" aria-hidden="true">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="7.5" width="18" height="12" rx="2" /><path stroke-linecap="round" stroke-linejoin="round" d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3 13h18" /></svg>
                                    </span>

                                    <div class="min-w-0">
                                        <a href="{{ route('employer.vacancies.edit', $vacancy) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $vacancy->title }}</a>
                                        <p class="mt-0.5 text-sm text-ink-muted">{{ $vacancy->employment_type->label() }} · {{ $vacancy->workplace_type->label() }}</p>

                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-muted">
                                            <span class="inline-flex items-center gap-1">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                                {{ collect([$vacancy->city, $vacancy->country])->filter()->join(', ') }}
                                            </span>

                                            <span class="inline-flex items-center gap-1">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2.5" y="6" width="19" height="12" rx="2" /><circle cx="12" cy="12" r="3" /></svg>
                                                {{ $vacancy->salaryLabel() ?? __('Not listed') }}
                                            </span>

                                            <span class="inline-flex items-center gap-1">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                                {{ $vacancy->application_deadline?->format('j M Y') ?? __('No deadline') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                    <x-badge :variant="$vacancy->status->badgeVariant()">{{ $vacancy->status->label() }}</x-badge>

                                    @if (! empty($vacancy->meeting_scheduled))
                                        <a href="{{ route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']) }}" class="rounded-full transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" aria-label="{{ __('View scheduled meetings for :role', ['role' => $vacancy->title]) }}">
                                            <x-badge variant="violet">{{ __('Meeting scheduled') }}</x-badge>
                                        </a>
                                    @elseif (! empty($vacancy->schedule_requested))
                                        <a href="{{ route('employer.vacancies.candidates.index', $vacancy) }}" class="rounded-full transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" aria-label="{{ __('View meeting request for :role', ['role' => $vacancy->title]) }}">
                                            <x-badge variant="warning">{{ __('Schedule requested') }}</x-badge>
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-4 flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($vacancy->isOpen())
                                        <a href="{{ route('employer.vacancies.candidates.index', $vacancy) }}" class="rounded-full transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" aria-label="{{ __('View qualified candidates for :role', ['role' => $vacancy->title]) }}">
                                            <x-badge variant="info">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 20v-6M12 20V6M18 20v-9" /></svg>
                                                {{ trans_choice(':count candidate|:count candidates', $vacancy->qualified_job_matches_count) }}
                                            </x-badge>
                                        </a>
                                    @endif

                                    @if ($vacancy->applications_count > 0)
                                        <a href="{{ route('employer.vacancies.applicants.index', $vacancy) }}" class="rounded-full transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel" aria-label="{{ __('View applicants for :role', ['role' => $vacancy->title]) }}">
                                            <x-badge variant="success">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9z" /></svg>
                                                {{ trans_choice(':count applicant|:count applicants', $vacancy->applications_count) }}
                                            </x-badge>
                                        </a>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($vacancy->isOpen())
                                        <x-button :href="route('employer.vacancies.candidates.index', $vacancy)" variant="ghost">
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 20v-6M12 20V6M18 20v-9" /></svg>
                                            {{ __('Candidates') }}
                                        </x-button>
                                    @endif

                                    <x-button :href="route('employer.vacancies.applicants.index', $vacancy)" variant="ghost">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9z" /></svg>
                                        {{ trans_choice(':count applicant|:count applicants', $vacancy->applications_count) }}
                                    </x-button>

                                    <x-button :href="route('employer.vacancies.edit', $vacancy)" variant="ghost">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 4.5 19.5 7.5 9 18l-4 1 1-4L16.5 4.5Zm-2 2 3 3" /></svg>
                                        {{ __('Edit') }}
                                    </x-button>

                                    @if ($vacancy->status === \App\Enums\VacancyStatus::Published)
                                        <form method="POST" action="{{ route('employer.vacancies.close', $vacancy) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="ghost">
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                                {{ __('Close') }}
                                            </x-button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('employer.vacancies.publish', $vacancy) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="ghost">
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5v-9m0 0-3 3m3-3 3 3M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                                {{ __('Publish') }}
                                            </x-button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">
                    <x-pagination :paginator="$vacancies" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
