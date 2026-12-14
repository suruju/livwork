<x-layouts.app :title="__('Candidate: :name', ['name' => $studentProfile->user->name])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('employer.vacancies.candidates.index', $vacancy) }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to candidates') }}
        </a>

        <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 gap-4">
                @if ($studentProfile->avatarUrl)
                    <img src="{{ $studentProfile->avatarUrl }}" alt="{{ $studentProfile->user->name }}" class="h-14 w-14 shrink-0 rounded-2xl object-cover ring-1 ring-inset ring-line">
                @else
                    <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                        {{ mb_strtoupper(mb_substr($studentProfile->user->name, 0, 1)) }}
                    </span>
                @endif

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="brand">{{ __('Qualified candidate') }}</x-badge>

                        @if ($isUnlocked)
                            <x-badge variant="success">{{ __('Unlocked') }}</x-badge>
                        @else
                            <x-badge variant="info">{{ __('Free preview') }}</x-badge>
                        @endif

                        @if ($isShortlisted)
                            <x-badge variant="warning">{{ __('Shortlisted') }}</x-badge>
                        @endif
                    </div>

                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $studentProfile->user->name }}</h1>
                    <p class="mt-2 text-sm text-ink-muted">{{ $studentProfile->headline ?: __('Student candidate') }}</p>
                    <p class="mt-1 text-xs text-ink-muted">{{ __('Qualified for :role', ['role' => $vacancy->title]) }}</p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-3">
                <p class="text-3xl font-semibold tracking-tight text-ink">{{ $match->score }}%</p>
                <x-badge :variant="$match->bandVariant()">{{ $match->bandLabel() }}</x-badge>
            </div>
        </header>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                @include('employer.candidates.partials.profile', ['profile' => $studentProfile])
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Shortlist')" :description="__('Keep this candidate on your radar for this vacancy.')">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm text-ink-muted">{{ __('Status') }}</span>

                        @if ($isShortlisted)
                            <x-badge variant="warning">{{ __('Shortlisted') }}</x-badge>
                        @else
                            <x-badge variant="neutral">{{ __('Not shortlisted') }}</x-badge>
                        @endif
                    </div>

                    @if ($isShortlisted && $shortlistRemovalLocked)
                        <x-alert type="info" class="mt-4">{{ __('This candidate has paid the interview deposit and cannot be removed from the shortlist.') }}</x-alert>
                    @else
                        <form method="POST" action="{{ route('employer.vacancies.candidates.shortlist', [$vacancy, $studentProfile]) }}" class="mt-4">
                            @csrf

                            @if ($isShortlisted)
                                <x-button type="submit" variant="danger" class="w-full">{{ __('Remove from shortlist') }}</x-button>
                            @else
                                <x-button type="submit" variant="orange" class="w-full">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M5 3.75A1.75 1.75 0 0 1 6.75 2h6.5A1.75 1.75 0 0 1 15 3.75v13.5a.75.75 0 0 1-1.14.64L10 15.5l-3.86 2.39A.75.75 0 0 1 5 17.25V3.75Z" />
                                    </svg>
                                    {{ __('Short List Candidate') }}
                                </x-button>
                            @endif
                        </form>
                    @endif
                </x-card>

                <x-card :title="__('Match score')" :description="__('How this candidate lines up with the vacancy.')">
                    <div class="flex items-center justify-between gap-4">
                        <p class="text-3xl font-semibold tracking-tight text-ink">{{ $match->score }}%</p>
                        <x-badge :variant="$match->bandVariant()">{{ $match->bandLabel() }}</x-badge>
                    </div>

                    <div class="mt-5 space-y-4">
                        @foreach ($match->breakdown['components'] ?? [] as $component)
                            @php
                                $componentPercentage = $component['max'] > 0 ? (int) round(100 * $component['score'] / $component['max']) : 0;
                            @endphp

                            <div>
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span class="font-medium text-ink">{{ __($component['label']) }}</span>
                                    <span class="text-ink-muted">{{ $component['score'] }}/{{ $component['max'] }}</span>
                                </div>

                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-panel-strong" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $component['max'] }}" aria-valuenow="{{ $component['score'] }}" aria-label="{{ __($component['label']) }}">
                                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $componentPercentage }}%"></div>
                                </div>

                                <p class="mt-1 text-xs leading-5 text-ink-muted">{{ __($component['detail']) }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if (! empty($match->breakdown['missing_skills']))
                        <div class="mt-5 border-t border-line/80 pt-4">
                            <p class="text-sm font-medium text-ink">{{ __('Skills to add') }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($match->breakdown['missing_skills'] as $skill)
                                    <x-badge variant="neutral">{{ $skill }}</x-badge>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </x-card>

                <x-card :title="__('Application')">
                    @if ($application)
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm text-ink-muted">{{ __('Status') }}</span>
                                <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                            </div>

                            <x-button :href="route('employer.applications.show', $application)" variant="secondary" class="w-full">{{ __('Review application') }}</x-button>
                        </div>
                    @else
                        <p class="text-sm leading-6 text-ink-muted">{{ __('This candidate has not applied for this vacancy. Resumes and cover letters are available only through applications.') }}</p>
                    @endif
                </x-card>

                <x-card :title="__('Role')">
                    <p class="font-semibold text-ink">{{ $vacancy->title }}</p>
                    <p class="mt-1 text-sm text-ink-muted">{{ $vacancy->city }}, {{ $vacancy->country }}</p>
                    <p class="mt-2 text-sm text-ink-muted">{{ $vacancy->salaryLabel() ?? __('Salary not listed') }}</p>

                    <div class="mt-4 space-y-2">
                        <x-button :href="route('employer.vacancies.candidates.index', $vacancy)" variant="secondary" class="w-full">{{ __('Back to candidates') }}</x-button>
                        <x-button :href="route('employer.vacancies.edit', $vacancy)" variant="secondary" class="w-full">{{ __('Edit vacancy') }}</x-button>

                        @if ($vacancy->isOpen())
                            <x-button :href="route('jobs.show', $vacancy)" variant="secondary" class="w-full">{{ __('View public role') }}</x-button>
                        @endif
                    </div>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
