<x-layouts.app :title="__('Jobs')">
    <div class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-72 bg-gradient-to-b from-brand-50/80 to-transparent"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <x-badge variant="brand">{{ __('Job board') }}</x-badge>
                    <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Find work that fits your landing.') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Browse open roles from employers who want to hear from international students.') }}</p>
                </div>

                @guest
                    <div class="flex flex-wrap gap-2">
                        <x-button :href="route('login')" variant="secondary">{{ __('Log in') }}</x-button>
                        <x-button :href="route('register')">{{ __('Create a profile') }}</x-button>
                    </div>
                @else
                    <div class="flex flex-wrap gap-2">
                        @if (auth()->user()->isStudent())
                            <x-button :href="route('student.matches.index')" variant="secondary">{{ __('My matches') }}</x-button>
                        @endif

                        <x-button :href="route('home')" variant="secondary">{{ __('Dashboard') }}</x-button>
                    </div>
                @endguest
            </header>

            <div class="mt-8 grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
                <form method="GET" action="{{ route('jobs.index') }}" class="h-fit rounded-2xl border border-line bg-panel p-4 shadow-card sm:p-5 lg:sticky lg:top-24">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-ink">{{ __('Filter roles') }}</h2>
                        <span class="rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 ring-1 ring-inset ring-brand-100">{{ __('Live board') }}</span>
                    </div>

                    <div class="mt-5 space-y-4">
                        <x-input name="q" :label="__('Search')" :value="$filters['q'] ?? ''" maxlength="100" placeholder="{{ __('Job title, company, or keyword') }}" />

                        <x-city-autocomplete name="city" :label="__('City')" :value="$filters['city'] ?? ''" maxlength="80" placeholder="{{ __('e.g. Manchester') }}" />

                        <x-select name="employment_type" :label="__('Employment type')">
                            <option value="">{{ __('Any type') }}</option>
                            @foreach ($employmentTypes as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['employment_type'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </x-select>

                        <x-select name="workplace_type" :label="__('Workplace')">
                            <option value="">{{ __('Any workplace') }}</option>
                            @foreach ($workplaceTypes as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['workplace_type'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="mt-5 space-y-3 border-t border-line pt-4">
                        <p class="text-sm text-ink-muted">{{ __(':count open roles', ['count' => $vacancies->total()]) }}</p>

                        <x-button type="submit" class="w-full">{{ __('Search jobs') }}</x-button>

                        @if (collect($filters)->filter()->isNotEmpty())
                            <x-button :href="route('jobs.index')" variant="ghost" class="w-full">{{ __('Clear filters') }}</x-button>
                        @endif
                    </div>
                </form>

                <div class="min-w-0">
                    @if ($vacancies->isEmpty())
                        <x-empty-state :title="__('No open roles match your filters')" :description="__('Try a broader search, another city, or clear the filters to see everything.')">
                            <x-slot:action>
                                <x-button :href="route('jobs.index')" variant="secondary">{{ __('Clear filters') }}</x-button>
                            </x-slot:action>
                        </x-empty-state>
                    @else
                        <div class="space-y-4">
                            @foreach ($vacancies as $vacancy)
                                @php
                                    $match = $jobMatches->get($vacancy->id);
                                @endphp

                                <a href="{{ route('jobs.show', $vacancy) }}" class="group block overflow-hidden rounded-2xl border border-line bg-panel p-5 shadow-card transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lg sm:p-6">
                                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                                        <div class="flex min-w-0 gap-4">
                                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-100 text-base font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                                                {{ mb_strtoupper(mb_substr($vacancy->company->name, 0, 1)) }}
                                            </span>

                                            <div class="min-w-0">
                                                <p class="text-sm font-medium text-ink-muted">{{ $vacancy->company->name }}</p>
                                                <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink transition group-hover:text-brand-700">{{ $vacancy->title }}</h2>
                                                <p class="mt-2 line-clamp-2 text-sm leading-6 text-ink-muted">{{ $vacancy->summary }}</p>

                                                <div class="mt-4 flex flex-wrap gap-2">
                                                    <x-badge>{{ $vacancy->employment_type->label() }}</x-badge>
                                                    <x-badge>{{ $vacancy->workplace_type->label() }}</x-badge>
                                                    <x-badge>{{ $vacancy->city }}, {{ $vacancy->country }}</x-badge>
                                                    @if ($vacancy->experience_level)
                                                        <x-badge variant="info">{{ $vacancy->experience_level->label() }}</x-badge>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="shrink-0 rounded-xl bg-panel-strong/40 p-4 text-sm text-ink-muted sm:w-44 sm:text-right">
                                            <p class="font-semibold text-ink">{{ $vacancy->salaryLabel() ?? __('Salary not listed') }}</p>
                                            <p class="mt-2">{{ $vacancy->application_deadline ? __('Apply by :date', ['date' => $vacancy->application_deadline->format('j M Y')]) : __('Open until filled') }}</p>

                                            @if ($match)
                                                <x-badge :variant="$match->bandVariant()" class="mt-3">{{ __(':score% match', ['score' => $match->score]) }}</x-badge>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>

                        <div class="mt-4">
                            <x-pagination :paginator="$vacancies" />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
