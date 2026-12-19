@php
    $score = max(0, min(100, (int) $completeness['score']));
    $nextStep = $completeness['missing'][0] ?? null;
@endphp

<x-layouts.app :title="__('Student dashboard')">
    <div class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-80 bg-gradient-to-b from-brand-50/80 via-brand-50/30 to-transparent"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <x-badge variant="brand">{{ __('Student') }}</x-badge>
                    <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Your landing plan starts here.') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">
                        {{ $profile?->headline ?: __('Build one profile for jobs and housing, then track matches as they arrive.') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('jobs.index')" variant="secondary">{{ __('Browse jobs') }}</x-button>
                    <x-button :href="route('student.resume.download')" variant="secondary">{{ __('Download resume') }}</x-button>
                    <x-button :href="route('student.profile.edit')">{{ __('Build profile') }}</x-button>
                </div>
            </header>

            <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <x-stat-card :label="__('Profile completion')" :value="$score.'%'" :description="__('Keep your profile current for better matches.')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M10 10.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM4.5 16.5c0-2.2 2.2-4 5.5-4s5.5 1.8 5.5 4" stroke-linecap="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :label="__('Applications')" :value="$applicationCount" :description="trans_choice(':count active application|:count active applications', $activeApplicationCount)">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 5.5h12v10H4v-10ZM7 5.5V4h6v1.5M4 9h12" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card
                    :href="route('student.appointments.scheduled')"
                    tone="emerald"
                    :label="__('Scheduled interviews')"
                    :value="$scheduledAppointmentCount"
                    :description="__('Open the list to view each role and chat with the employer.')"
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :label="__('Housing inquiries')" :value="$inquiryCount" :description="trans_choice(':count active inquiry|:count active inquiries', $activeInquiryCount)">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="m3.5 8.5 6.5-5 6.5 5v8h-13v-8Z" stroke-linejoin="round" />
                            <path d="M8 16.5v-5h4v5" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card
                    :label="__('Recommended roles')"
                    :value="$matchCount"
                    :description="$topMatches->isNotEmpty() ? __('Your top match is :score%.', ['score' => $topMatches->first()->score]) : __('Complete your profile to see matches.')"
                >
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="m10 3 1.7 4.3L16 9l-4.3 1.7L10 15l-1.7-4.3L4 9l4.3-1.7L10 3Z" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-3">
                <div class="space-y-6 lg:col-span-2">
                    @if ($nextStep)
                        <x-alert type="info" :title="__('Next best step')">
                            {{ $nextStep }}
                        </x-alert>
                    @else
                        <x-alert type="success" :title="__('Profile complete')">
                            {{ __('You are ready for matching. Keep your details current as your plans change.') }}
                        </x-alert>
                    @endif

                    @if (($pendingAppointmentCount ?? 0) > 0)
                        <x-alert type="warning" :title="trans_choice(':count pending appointment|:count pending appointments', $pendingAppointmentCount)">
                            {{ __('An employer wants to meet you.') }}
                            <a href="{{ route('student.appointments.index') }}" class="font-semibold underline">{{ __('View pending appointments') }}</a>
                        </x-alert>
                    @endif

                    <x-card :title="__('Recommended for you')" :description="__('Open roles ranked against your profile.')">
                        @if (! $profile?->hasMatchingSignals())
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-sm leading-6 text-ink-muted">{{ __('Add skills, study details, and a preferred city to unlock job matches.') }}</p>
                                <x-button :href="route('student.profile.edit')" variant="secondary">{{ __('Build profile') }}</x-button>
                            </div>
                        @elseif ($topMatches->isEmpty())
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-sm leading-6 text-ink-muted">{{ __('No recommendations yet. Refresh your matches or browse the job board.') }}</p>
                                <x-button :href="route('student.matches.index')" variant="secondary">{{ __('View matches') }}</x-button>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($topMatches as $match)
                                    <x-job-match-card :match="$match" />
                                @endforeach
                            </div>

                            <x-button :href="route('student.matches.index')" variant="secondary" class="mt-4 w-full">{{ __('View all matches') }}</x-button>
                        @endif
                    </x-card>

                    <x-card :title="__('Recent applications')" :description="__('Your latest roles and their current status.')">
                        @if ($recentApplications->isEmpty())
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-sm leading-6 text-ink-muted">{{ __('You have not applied to a role yet. Browse the job board to get started.') }}</p>
                                <x-button :href="route('jobs.index')" variant="secondary">{{ __('Browse jobs') }}</x-button>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($recentApplications as $application)
                                    <a href="{{ route('student.applications.show', $application) }}" class="flex flex-col gap-3 rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-panel-strong/70 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink">{{ $application->vacancy->title }}</p>
                                            <p class="mt-1 truncate text-sm text-ink-muted">{{ $application->vacancy->company->name }} · {{ $application->created_at->format('j M Y') }}</p>
                                        </div>

                                        <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                                    </a>
                                @endforeach
                            </div>

                            <x-button :href="route('student.applications.index')" variant="secondary" class="mt-4 w-full">{{ __('View all applications') }}</x-button>
                        @endif
                    </x-card>

                    <x-card :title="__('Recent housing inquiries')" :description="__('The rooms you have asked about and their latest status.')">
                        @if ($recentInquiries->isEmpty())
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <p class="text-sm leading-6 text-ink-muted">{{ __('You have not asked about a room yet. Browse housing to compare safe options near your campus.') }}</p>
                                <x-button :href="route('housing.index')" variant="secondary">{{ __('Browse housing') }}</x-button>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($recentInquiries as $inquiry)
                                    <a href="{{ route('student.housing-inquiries.show', $inquiry) }}" class="flex flex-col gap-3 rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-panel-strong/70 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink">{{ $inquiry->property->title }}</p>
                                            <p class="mt-1 truncate text-sm text-ink-muted">{{ $inquiry->property->hostProfile->user->name }} · {{ __('Move-in :date', ['date' => $inquiry->move_in_date->format('j M Y')]) }}</p>
                                        </div>

                                        <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
                                    </a>
                                @endforeach
                            </div>

                            <x-button :href="route('student.housing-inquiries.index')" variant="secondary" class="mt-4 w-full">{{ __('View all housing inquiries') }}</x-button>
                        @endif
                    </x-card>

                    <x-card :title="__('Your profile')" :description="__('A strong profile powers your resume PDF, job matching, and housing preferences.')">
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <x-button :href="route('student.profile.edit')" class="flex-1">{{ __('Edit profile') }}</x-button>
                            <x-button :href="route('student.resume.download')" variant="secondary" class="flex-1">{{ __('Download generated PDF') }}</x-button>
                        </div>
                    </x-card>
                </div>

                <x-profile-completeness :score="$completeness['score']" :missing="$completeness['missing']" />
            </div>
        </div>
    </div>
</x-layouts.app>
