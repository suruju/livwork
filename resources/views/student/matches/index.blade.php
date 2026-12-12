<x-layouts.app :title="__('Recommended jobs')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Matches') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Recommended jobs') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Roles ranked against your skills, study level, experience, location, and arrival date.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('jobs.index')" variant="secondary">{{ __('Browse all jobs') }}</x-button>

                <form method="POST" action="{{ route('student.matches.refresh') }}">
                    @csrf
                    <x-button type="submit">{{ __('Refresh matches') }}</x-button>
                </form>
            </div>
        </header>

        @if (! $profile?->hasMatchingSignals())
            <div class="mt-8">
                <x-empty-state :title="__('Build your profile to unlock matches')" :description="__('Add your skills, study level, preferred city, and experience so we can rank open roles for you.')">
                    <x-slot:action>
                        <x-button :href="route('student.profile.edit')">{{ __('Build profile') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @elseif ($matches->isEmpty())
            <div class="mt-8">
                <x-empty-state :title="__('No recommendations yet')" :description="__('Refresh your matches or browse the job board while more roles are published.')">
                    <x-slot:action>
                        <form method="POST" action="{{ route('student.matches.refresh') }}">
                            @csrf
                            <x-button type="submit">{{ __('Refresh matches') }}</x-button>
                        </form>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <x-card padding="p-5">
                    <p class="text-sm text-ink-muted">{{ __('Recommended roles') }}</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $matchCount }}</p>
                </x-card>

                <x-card padding="p-5">
                    <p class="text-sm text-ink-muted">{{ __('Strong matches') }}</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $strongCount }}</p>
                    <p class="mt-3 text-xs text-ink-muted">{{ __('Roles scoring 80% or higher.') }}</p>
                </x-card>

                <x-card padding="p-5">
                    <p class="text-sm text-ink-muted">{{ __('Best match') }}</p>
                    <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $topScore }}%</p>
                    <p class="mt-3 text-xs text-ink-muted">{{ __('Your highest-scoring open role.') }}</p>
                </x-card>
            </div>

            <div class="mt-6 grid gap-4 lg:grid-cols-2">
                @foreach ($matches as $match)
                    <x-job-match-card :match="$match" />
                @endforeach
            </div>

            <div class="mt-4">
                <x-pagination :paginator="$matches" />
            </div>

            <p class="mt-6 text-xs leading-5 text-ink-muted">{{ __('Match scores are guidance based on the details in your profile. Employers still review every application.') }}</p>
        @endif
    </div>
</x-layouts.app>
