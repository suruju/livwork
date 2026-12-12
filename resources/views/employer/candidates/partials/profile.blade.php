@php
    $salaryCurrency = $profile->expected_salary_currency ?: $profile->currency ?: 'GBP';
@endphp

<div class="space-y-6">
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

            <div>
                <dt class="text-ink-muted">{{ __('Expected salary') }}</dt>
                <dd class="mt-1 font-medium text-ink">
                    @if ($profile->expected_salary_min || $profile->expected_salary_max)
                        {{ $salaryCurrency }}
                        @if ($profile->expected_salary_min && $profile->expected_salary_max)
                            {{ number_format($profile->expected_salary_min) }} – {{ number_format($profile->expected_salary_max) }}
                        @else
                            {{ number_format($profile->expected_salary_min ?: $profile->expected_salary_max) }}
                        @endif
                        / {{ __('month') }}
                    @else
                        {{ __('Not provided') }}
                    @endif
                </dd>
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
</div>
