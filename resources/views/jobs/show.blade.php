<x-layouts.app :title="$vacancy->title">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('jobs.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to jobs') }}
        </a>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-2xl border border-line bg-panel p-6 shadow-card sm:p-8">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex min-w-0 gap-4">
                            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                                {{ mb_strtoupper(mb_substr($vacancy->company->name, 0, 1)) }}
                            </span>

                            <div class="min-w-0">
                                <p class="text-sm font-medium text-ink-muted">{{ $vacancy->company->name }}</p>
                                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $vacancy->title }}</h1>
                                <p class="mt-2 text-sm text-ink-muted">{{ $vacancy->city }}, {{ $vacancy->country }}</p>
                            </div>
                        </div>

                        <x-badge variant="success">{{ __('Open') }}</x-badge>
                    </div>

                    <p class="mt-6 text-base leading-7 text-ink-muted">{{ $vacancy->summary }}</p>

                    <div class="mt-6 flex flex-wrap gap-2">
                        <x-badge>{{ $vacancy->employment_type->label() }}</x-badge>
                        <x-badge>{{ $vacancy->workplace_type->label() }}</x-badge>
                        @if ($vacancy->experience_level)
                            <x-badge variant="info">{{ $vacancy->experience_level->label() }}</x-badge>
                        @endif
                        @if ($vacancy->min_study_level)
                            <x-badge variant="info">{{ $vacancy->min_study_level->label() }}+</x-badge>
                        @endif
                    </div>
                </div>

                <x-card :title="__('About the role')">
                    <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $vacancy->description }}</div>
                </x-card>

                @if ($vacancy->responsibilities)
                    <x-card :title="__('Responsibilities')">
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $vacancy->responsibilities }}</div>
                    </x-card>
                @endif

                @if ($vacancy->requirements)
                    <x-card :title="__('Requirements')">
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $vacancy->requirements }}</div>
                    </x-card>
                @endif

                @if ($vacancy->benefits)
                    <x-card :title="__('Benefits')">
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $vacancy->benefits }}</div>
                    </x-card>
                @endif

                @if ($vacancy->required_skills || $vacancy->preferred_skills)
                    <x-card :title="__('Skills')" :description="__('Useful signals for your profile and future matching.')">
                        <div class="space-y-5">
                            @if ($vacancy->required_skills)
                                <div>
                                    <p class="text-sm font-medium text-ink">{{ __('Required') }}</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($vacancy->required_skills as $skill)
                                            <x-badge variant="brand">{{ $skill }}</x-badge>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($vacancy->preferred_skills)
                                <div>
                                    <p class="text-sm font-medium text-ink">{{ __('Preferred') }}</p>
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($vacancy->preferred_skills as $skill)
                                            <x-badge>{{ $skill }}</x-badge>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </x-card>
                @endif
            </div>

            <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start">
                @if ($jobMatch)
                    <x-card :title="__('Your match')" :description="__('How this role lines up with your profile.')">
                        <div class="flex items-center justify-between gap-4">
                            <p class="text-3xl font-semibold tracking-tight text-ink">{{ $jobMatch->score }}%</p>
                            <x-badge :variant="$jobMatch->bandVariant()">{{ $jobMatch->bandLabel() }}</x-badge>
                        </div>

                        <div class="mt-5 space-y-4">
                            @foreach ($jobMatch->breakdown['components'] ?? [] as $component)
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

                        @if (! empty($jobMatch->breakdown['missing_skills']))
                            <div class="mt-5 border-t border-line pt-4">
                                <p class="text-sm font-medium text-ink">{{ __('Skills to add') }}</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    @foreach ($jobMatch->breakdown['missing_skills'] as $skill)
                                        <x-badge variant="neutral">{{ $skill }}</x-badge>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <x-button :href="route('student.matches.index')" variant="secondary" class="mt-5 w-full">{{ __('See all matches') }}</x-button>
                    </x-card>
                @endif

                <x-card :title="__('Role summary')">
                    <dl class="space-y-4 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Salary') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $vacancy->salaryLabel() ?? __('Not listed') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Hours') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $vacancy->hours_per_week ? __(':hours per week', ['hours' => $vacancy->hours_per_week]) : __('Flexible') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Start date') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $vacancy->start_date?->format('j M Y') ?? __('To be agreed') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Deadline') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $vacancy->application_deadline?->format('j M Y') ?? __('Open until filled') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Positions') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $vacancy->positions_available }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card :title="__('How to apply')">
                    @auth
                        @if (auth()->user()->isStudent())
                            @if ($application)
                                <div class="space-y-4">
                                    <x-alert type="info" :title="__('Application sent')">
                                        {{ __('You applied on :date.', ['date' => $application->created_at->format('j M Y')]) }}
                                    </x-alert>

                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                                        <span class="text-sm text-ink-muted">{{ __('Your status') }}</span>
                                        <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                                    </div>

                                    <x-button :href="route('student.applications.show', $application)" class="w-full">{{ __('View application') }}</x-button>
                                </div>
                            @else
                                <form method="POST" action="{{ route('student.applications.store', $vacancy) }}" class="space-y-4">
                                    @csrf

                                    <x-textarea
                                        name="cover_letter"
                                        :label="__('Cover letter')"
                                        :value="old('cover_letter')"
                                        rows="4"
                                        maxlength="4000"
                                        :hint="__('Optional. Tell the employer why this role fits your plans.')"
                                    />

                                    <x-button type="submit" class="w-full">{{ __('Apply now') }}</x-button>

                                    <p class="text-xs leading-5 text-ink-muted">{{ __('Your profile and generated resume are shared with the employer when you apply.') }}</p>
                                </form>
                            @endif
                        @else
                            <x-alert type="info">
                                {{ __('Register as Job Seeker to apply for vacancies on LivWork') }}
                            </x-alert>
                        @endif
                    @else
                        <x-alert type="info">
                            {{ __('Log in with a student account to apply, or create one in a minute.') }}
                        </x-alert>

                        <div class="mt-4 flex gap-2">
                            <x-button :href="route('login')" variant="secondary" class="flex-1">{{ __('Log in') }}</x-button>
                            <x-button :href="route('register')" class="flex-1">{{ __('Create account') }}</x-button>
                        </div>
                    @endauth

                    @if ($vacancy->application_url)
                        <div class="mt-5 border-t border-line pt-5">
                            <x-button :href="$vacancy->application_url" variant="secondary" class="w-full" target="_blank" rel="noopener noreferrer">
                                {{ __('Apply on company site') }}
                            </x-button>
                        </div>
                    @endif
                </x-card>

                <x-card :title="__('About :company', ['company' => $vacancy->company->name])">
                    <div class="space-y-3 text-sm leading-6 text-ink-muted">
                        @if ($vacancy->company->industry || $vacancy->company->company_size)
                            <p>{{ collect([$vacancy->company->industry, $vacancy->company->company_size])->filter()->join(' · ') }}</p>
                        @endif

                        @if ($vacancy->company->city || $vacancy->company->country)
                            <p>{{ collect([$vacancy->company->city, $vacancy->company->country])->filter()->join(', ') }}</p>
                        @endif

                        <p>{{ $vacancy->company->description ?: __('This employer has not added a company description yet.') }}</p>
                    </div>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
