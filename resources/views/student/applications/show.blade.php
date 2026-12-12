@php
    $vacancy = $application->vacancy;
    $company = $vacancy->company;
@endphp

<x-layouts.app :title="__('Application for :role', ['role' => $vacancy->title])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('student.applications.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">←</span>
            {{ __('Back to applications') }}
        </a>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-2xl border border-line bg-panel p-6 shadow-card sm:p-8">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex min-w-0 gap-4">
                            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                                {{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}
                            </span>

                            <div class="min-w-0">
                                <p class="text-sm font-medium text-ink-muted">{{ $company->name }}</p>
                                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $vacancy->title }}</h1>
                                <p class="mt-2 text-sm text-ink-muted">{{ $vacancy->city }}, {{ $vacancy->country }}</p>
                            </div>
                        </div>

                        <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                    </div>
                </div>

                <x-card :title="__('Cover letter')" :description="__('The note you sent with this application.')">
                    @if ($application->cover_letter)
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $application->cover_letter }}</div>
                    @else
                        <x-alert type="info">
                            {{ __('You did not include a cover letter with this application.') }}
                        </x-alert>
                    @endif
                </x-card>

                <x-card :title="__('Application details')">
                    <dl class="space-y-4 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Applied') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $application->created_at->format('j M Y, H:i') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Last status change') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ ($application->status_updated_at ?? $application->created_at)->format('j M Y, H:i') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Application number') }}</dt>
                            <dd class="text-right font-medium text-ink">#{{ $application->id }}</dd>
                        </div>
                    </dl>
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Status')" :description="__('Your employer updates this as your application moves forward.')">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                        <span class="text-sm text-ink-muted">{{ __('Current status') }}</span>
                        <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                    </div>

                    @if ($application->isWithdrawable())
                        <form method="POST" action="{{ route('student.applications.withdraw', $application) }}" class="mt-4">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" variant="danger" class="w-full">{{ __('Withdraw application') }}</x-button>
                        </form>

                        <p class="mt-3 text-xs leading-5 text-ink-muted">{{ __('Withdrawing tells the employer you no longer want to be considered.') }}</p>
                    @endif
                </x-card>

                <x-card :title="__('Role summary')">
                    <p class="text-sm leading-6 text-ink-muted">{{ $vacancy->summary }}</p>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Type') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $vacancy->employment_type->label() }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Salary') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $vacancy->salaryLabel() ?? __('Not listed') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Deadline') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $vacancy->application_deadline?->format('j M Y') ?? __('Open until filled') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5">
                        <x-button :href="route('jobs.show', $vacancy)" variant="secondary" class="w-full">{{ __('View role') }}</x-button>
                    </div>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
