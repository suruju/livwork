<x-layouts.app :title="__('Employer dashboard')">
    <div class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-80 bg-gradient-to-b from-brand-50/80 via-brand-50/30 to-transparent"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <x-badge variant="brand">{{ __('Employer') }}</x-badge>
                    <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Hire motivated international talent.') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Your employer workspace for company details, vacancies, and the public job board.') }}</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('jobs.index')" variant="secondary">{{ __('View job board') }}</x-button>
                    <x-button :href="route('employer.vacancies.index')" variant="secondary">{{ __('Manage vacancies') }}</x-button>
                    <x-button :href="route('employer.vacancies.create')">{{ __('Post a vacancy') }}</x-button>
                </div>
            </header>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-stat-card :label="__('Active roles')" :value="$activeCount" :description="__('Published and still accepting interest.')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 5.5h12v10H4v-10ZM7 5.5V4h6v1.5M4 9h12" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :label="__('Drafts')" :value="$draftCount" :description="__('Saved but not visible to students yet.')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M5 3.5h7l3 3v10H5v-13Z" stroke-linejoin="round" />
                            <path d="M12 3.5v3h3" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :label="__('Total roles')" :value="$totalCount" :description="__('Everything in your employer workspace.')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M3.5 6.5h13v9h-13v-9ZM3.5 10h13" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M7.5 6.5V5h5v1.5" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :label="__('Applications')" :value="$applicationCount" :description="trans_choice(':count new application|:count new applications', $newApplicationCount)">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M10 10.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM4.5 16.5c0-2.2 2.2-4 5.5-4s5.5 1.8 5.5 4" stroke-linecap="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    @if (! $company->description)
                        <x-alert type="info" :title="__('Complete your company profile')">
                            {{ __('Students see your company name on every role. Add a short description so they know who they would be working with.') }}
                            <a href="{{ route('employer.company.edit') }}" class="font-semibold underline underline-offset-4">{{ __('Add company details') }}</a>
                        </x-alert>
                    @endif

                    <x-card :title="__('Recent vacancies')" :description="__('Your latest drafts and live roles.')">
                        @if ($recentVacancies->isEmpty())
                            <x-empty-state :title="__('No vacancies yet')" :description="__('Create your first role to start building a shortlist.')">
                                <x-slot:action>
                                    <x-button :href="route('employer.vacancies.create')">{{ __('Post a vacancy') }}</x-button>
                                </x-slot:action>
                            </x-empty-state>
                        @else
                            <div class="space-y-4">
                                @foreach ($recentVacancies as $vacancy)
                                    <article class="rounded-2xl border border-line bg-panel p-4 shadow-sm transition hover:border-brand-200 sm:p-5">
                                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-200" aria-hidden="true">
                                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="7.5" width="18" height="12" rx="2" /><path stroke-linecap="round" stroke-linejoin="round" d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3 13h18" /></svg>
                                                </span>

                                                <div class="min-w-0">
                                                    <a href="{{ route('employer.vacancies.edit', $vacancy) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $vacancy->title }}</a>
                                                    <p class="mt-1 inline-flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-muted">
                                                        <span class="inline-flex items-center gap-1">
                                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                                            {{ $vacancy->city }}, {{ $vacancy->country }}
                                                        </span>
                                                        <span aria-hidden="true">·</span>
                                                        <span>{{ $vacancy->employment_type->label() }}</span>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                                <x-badge :variant="$vacancy->status->badgeVariant()">{{ $vacancy->status->label() }}</x-badge>

                                                @if (! empty($vacancy->meeting_scheduled))
                                                    <a
                                                        href="{{ route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'scheduled']) }}"
                                                        class="rounded-full transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel"
                                                        aria-label="{{ __('View scheduled meetings for :role', ['role' => $vacancy->title]) }}"
                                                    >
                                                        <x-badge variant="violet">{{ __('Meeting scheduled') }}</x-badge>
                                                    </a>
                                                @elseif (! empty($vacancy->schedule_requested))
                                                    <a
                                                        href="{{ route('employer.vacancies.candidates.index', $vacancy) }}"
                                                        class="rounded-full transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel"
                                                        aria-label="{{ __('View meeting request for :role', ['role' => $vacancy->title]) }}"
                                                    >
                                                        <x-badge variant="warning">{{ __('Schedule requested') }}</x-badge>
                                                    </a>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="mt-4 flex flex-col gap-3 border-t border-line pt-3 sm:flex-row sm:items-center sm:justify-between">
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($vacancy->isOpen())
                                                    <a
                                                        href="{{ route('employer.vacancies.candidates.index', $vacancy) }}"
                                                        class="rounded-full transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel"
                                                        aria-label="{{ __('View qualified candidates for :role', ['role' => $vacancy->title]) }}"
                                                    >
                                                        <x-badge variant="info">
                                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 20v-6M12 20V6M18 20v-9" /></svg>
                                                            {{ trans_choice(':count qualified candidate|:count qualified candidates', $vacancy->qualified_job_matches_count) }}
                                                        </x-badge>
                                                    </a>
                                                @endif

                                                @if ($vacancy->applications_count > 0)
                                                    <a
                                                        href="{{ route('employer.vacancies.applicants.index', $vacancy) }}"
                                                        class="rounded-full transition hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-panel"
                                                        aria-label="{{ __('View applicants for :role', ['role' => $vacancy->title]) }}"
                                                    >
                                                        <x-badge variant="success">
                                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9z" /></svg>
                                                            {{ trans_choice(':count applicant|:count applicants', $vacancy->applications_count) }}
                                                        </x-badge>
                                                    </a>
                                                @endif
                                            </div>

                                            <span class="inline-flex items-center gap-1.5 text-sm text-ink-muted">
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                                {{ $vacancy->application_deadline?->format('j M') ?? __('No deadline') }}
                                            </span>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </x-card>
                </div>

                <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
                    <x-card :title="__('Company profile')" :description="__('Your public-facing employer identity.')">
                        <div class="space-y-3">
                            <p class="text-base font-semibold text-ink">{{ $company->name }}</p>

                            @if ($company->industry || $company->company_size)
                                <p class="text-sm text-ink-muted">{{ collect([$company->industry, $company->company_size])->filter()->join(' · ') }}</p>
                            @endif

                            @if ($company->city || $company->country)
                                <p class="text-sm text-ink-muted">{{ collect([$company->city, $company->country])->filter()->join(', ') }}</p>
                            @endif

                            <p class="text-sm leading-6 text-ink-muted">{{ $company->description ?: __('Add a short description so students know who they would be working with.') }}</p>
                        </div>

                        <div class="mt-5">
                            <x-button :href="route('employer.company.edit')" variant="secondary" class="w-full">{{ __('Edit company profile') }}</x-button>
                        </div>
                    </x-card>

                    <x-card :title="__('Applications')" :description="__('Newest applicants across your roles.')">
                        @if ($recentApplications->isEmpty())
                            <p class="text-sm leading-6 text-ink-muted">{{ __('No applications yet. Publish a role and share it with students to start building a shortlist.') }}</p>

                            <div class="mt-4">
                                <x-button :href="route('employer.vacancies.index')" variant="secondary" class="w-full">{{ __('Manage vacancies') }}</x-button>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($recentApplications as $application)
                                    <a href="{{ route('employer.applications.show', $application) }}" class="flex flex-col gap-2 rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-panel-strong/70">
                                        <div class="flex items-start justify-between gap-3">
                                            <p class="truncate font-semibold text-ink">{{ $application->studentProfile->user->name }}</p>
                                            <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                                        </div>

                                        <p class="truncate text-sm text-ink-muted">{{ $application->vacancy->title }}</p>
                                    </a>
                                @endforeach
                            </div>

                            <div class="mt-4">
                                <x-button :href="route('employer.vacancies.index')" variant="secondary" class="w-full">{{ __('Review by vacancy') }}</x-button>
                            </div>
                        @endif
                    </x-card>
                </aside>
            </div>
        </div>
    </div>
</x-layouts.app>
