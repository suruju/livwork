<x-layouts.app :title="__('Edit vacancy')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand">{{ __('Employer') }}</x-badge>
                    <x-badge :variant="$vacancy->status->badgeVariant()">{{ $vacancy->status->label() }}</x-badge>
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $vacancy->title }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Update the role details, then publish or close it when the hiring situation changes.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('employer.vacancies.index')" variant="secondary">{{ __('All vacancies') }}</x-button>
                @if ($vacancy->isOpen())
                    <x-button :href="route('jobs.show', $vacancy)" variant="secondary">{{ __('View public page') }}</x-button>
                @endif
            </div>
        </header>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @include('employer.vacancies.partials.form', [
                    'action' => route('employer.vacancies.update', $vacancy),
                    'method' => 'PUT',
                    'submitLabel' => __('Save changes'),
                    'vacancy' => $vacancy,
                ])
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Visibility')" :description="__('Students only see published roles that have not passed their deadline.')">
                    <div class="space-y-4 text-sm text-ink-muted">
                        <div class="flex items-center justify-between gap-3">
                            <span>{{ __('Status') }}</span>
                            <x-badge :variant="$vacancy->status->badgeVariant()">{{ $vacancy->status->label() }}</x-badge>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span>{{ __('Published') }}</span>
                            <span class="text-ink">{{ $vacancy->published_at?->format('j M Y') ?? __('Not yet') }}</span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span>{{ __('Deadline') }}</span>
                            <span class="text-ink">{{ $vacancy->application_deadline?->format('j M Y') ?? __('No deadline') }}</span>
                        </div>
                    </div>

                    <div class="mt-5 space-y-2">
                        @if ($vacancy->status === \App\Enums\VacancyStatus::Published)
                            <form method="POST" action="{{ route('employer.vacancies.close', $vacancy) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="secondary" class="w-full">{{ __('Close applications') }}</x-button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('employer.vacancies.publish', $vacancy) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" class="w-full">{{ $vacancy->status === \App\Enums\VacancyStatus::Closed ? __('Reopen vacancy') : __('Publish vacancy') }}</x-button>
                            </form>
                        @endif
                    </div>
                </x-card>

                <x-card :title="__('Candidate preview')" :description="__('This is the summary students see on the job board.')">
                    <div class="space-y-3">
                        <p class="text-sm font-semibold text-ink">{{ $vacancy->title }}</p>
                        <p class="text-sm leading-6 text-ink-muted">{{ $vacancy->summary }}</p>
                        <div class="flex flex-wrap gap-2">
                            <x-badge>{{ $vacancy->employment_type->label() }}</x-badge>
                            <x-badge>{{ $vacancy->workplace_type->label() }}</x-badge>
                            <x-badge>{{ $vacancy->city }}, {{ $vacancy->country }}</x-badge>
                        </div>
                    </div>
                </x-card>

                <x-card :title="__('Danger zone')" :description="__('Deleting a vacancy removes it from your employer workspace.')">
                    <form method="POST" action="{{ route('employer.vacancies.destroy', $vacancy) }}" onsubmit="return confirm('{{ __('Delete this vacancy?') }}')">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" class="w-full">{{ __('Delete vacancy') }}</x-button>
                    </form>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
