@php
    $profile = $application->studentProfile;
    $user = $profile->user;
    $vacancy = $application->vacancy;
@endphp

<x-layouts.app :title="__('Applicant: :name', ['name' => $user->name])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('employer.vacancies.applicants.index', $vacancy) }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to applicants') }}
        </a>

        <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 gap-4">
                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </span>

                <div class="min-w-0">
                    <x-badge variant="brand">{{ __('Applicant') }}</x-badge>
                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $user->name }}</h1>
                    <p class="mt-2 text-sm text-ink-muted">{{ $profile->headline ?: __('Student applicant') }}</p>
                    <p class="mt-1 text-xs text-ink-muted">{{ __('Applied for :role on :date', ['role' => $vacancy->title, 'date' => $application->created_at->format('j M Y')]) }}</p>
                </div>
            </div>

            <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
        </header>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card :title="__('Candidate profile')">
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-ink-muted">{{ __('Location') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ collect([$profile->city, $profile->country])->filter()->join(', ') ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Study level') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $profile->study_level?->label() ?? __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Institution') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $profile->institution ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Arrival') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $profile->arrival_date?->format('F Y') ?? __('Not provided') }}</dd>
                        </div>
                    </dl>

                    @if ($profile->linkedin_url || $profile->portfolio_url)
                        <div class="mt-5 flex flex-wrap gap-2 border-t border-line/80 pt-5">
                            @if ($profile->linkedin_url)
                                <x-button :href="$profile->linkedin_url" variant="secondary" target="_blank" rel="noopener noreferrer">{{ __('LinkedIn') }}</x-button>
                            @endif

                            @if ($profile->portfolio_url)
                                <x-button :href="$profile->portfolio_url" variant="secondary" target="_blank" rel="noopener noreferrer">{{ __('Portfolio') }}</x-button>
                            @endif
                        </div>
                    @endif
                </x-card>

                @if ($profile->summary)
                    <x-card :title="__('Profile summary')">
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $profile->summary }}</div>
                    </x-card>
                @endif

                @if ($profile->experiences->isNotEmpty())
                    <x-card :title="__('Experience')">
                        <div class="space-y-5">
                            @foreach ($profile->experiences as $experience)
                                <div>
                                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <p class="font-semibold text-ink">{{ $experience->title }}</p>
                                            <p class="text-sm text-ink-muted">
                                                {{ $experience->company }}@if ($experience->location) · {{ $experience->location }}@endif
                                            </p>
                                        </div>

                                        <p class="text-xs text-ink-muted">
                                            {{ $experience->start_date->format('M Y') }} –
                                            {{ $experience->is_current ? __('Present') : $experience->end_date?->format('M Y') }}
                                        </p>
                                    </div>

                                    @if ($experience->description)
                                        <div class="mt-2 whitespace-pre-line text-sm leading-6 text-ink-muted">{{ $experience->description }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                @if ($profile->educations->isNotEmpty())
                    <x-card :title="__('Education')">
                        <div class="space-y-5">
                            @foreach ($profile->educations as $education)
                                <div>
                                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <p class="font-semibold text-ink">{{ $education->degree }}</p>
                                            <p class="text-sm text-ink-muted">
                                                {{ $education->institution }}@if ($education->field_of_study) · {{ $education->field_of_study }}@endif
                                            </p>
                                        </div>

                                        <p class="text-xs text-ink-muted">
                                            {{ $education->start_date->format('M Y') }} –
                                            {{ $education->is_current ? __('Present') : $education->end_date?->format('M Y') }}
                                        </p>
                                    </div>

                                    @if ($education->description)
                                        <div class="mt-2 whitespace-pre-line text-sm leading-6 text-ink-muted">{{ $education->description }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                @if ($profile->skills->isNotEmpty())
                    <x-card :title="__('Skills')">
                        <div class="flex flex-wrap gap-2">
                            @foreach ($profile->skills as $skill)
                                <x-badge variant="brand">{{ $skill->name }}</x-badge>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                <x-card :title="__('Cover letter')">
                    @if ($application->cover_letter)
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $application->cover_letter }}</div>
                    @else
                        <x-alert type="info">{{ __('No cover letter was included.') }}</x-alert>
                    @endif
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Application status')" :description="__('Students see these updates immediately.')">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                        <span class="text-sm text-ink-muted">{{ __('Current status') }}</span>
                        <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                    </div>

                    @if ($application->status === \App\Enums\ApplicationStatus::Withdrawn)
                        <div class="mt-4">
                            <x-alert type="warning">
                                {{ __('The student withdrew this application, so its status can no longer be changed.') }}
                            </x-alert>
                        </div>
                    @else
                        <form method="POST" action="{{ route('employer.applications.status', $application) }}" class="mt-4 space-y-4">
                            @csrf
                            @method('PATCH')

                            <x-select name="status" :label="__('Set status')" hint="{{ __('Choose the next step for this candidate.') }}">
                                @foreach ($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $application->status->value) === $value)>{{ $label }}</option>
                                @endforeach
                            </x-select>

                            <x-button type="submit" class="w-full">{{ __('Update status') }}</x-button>
                        </form>
                    @endif
                </x-card>

                <x-card :title="__('Resume')" :description="__('Download the student’s generated or uploaded resume.')">
                    <div class="space-y-3">
                        <x-button :href="route('employer.applications.resume', $application)" variant="secondary" class="w-full">{{ __('Download generated PDF') }}</x-button>

                        @if ($profile->resume_path)
                            <x-button :href="route('employer.applications.resume.uploaded', $application)" variant="secondary" class="w-full">{{ __('Download uploaded resume') }}</x-button>
                        @endif
                    </div>
                </x-card>

                <x-card :title="__('Role')">
                    <p class="font-semibold text-ink">{{ $vacancy->title }}</p>
                    <p class="mt-1 text-sm text-ink-muted">{{ $vacancy->city }}, {{ $vacancy->country }}</p>

                    <div class="mt-4 space-y-2">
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
