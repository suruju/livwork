@props([
    'match',
])

@php
    $vacancy = $match->vacancy;
@endphp

<a href="{{ route('jobs.show', $vacancy) }}" class="group block rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-300 hover:bg-panel-strong/70">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="flex min-w-0 gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-sm font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                {{ mb_strtoupper(mb_substr($vacancy->company->name, 0, 1)) }}
            </span>

            <div class="min-w-0">
                <p class="truncate text-xs font-medium text-ink-muted">{{ $vacancy->company->name }}</p>
                <p class="mt-1 truncate font-semibold text-ink transition group-hover:text-brand-700">{{ $vacancy->title }}</p>
                <p class="mt-1 line-clamp-1 text-sm text-ink-muted">{{ $vacancy->summary }}</p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <x-badge>{{ $vacancy->city }}</x-badge>
                    <x-badge>{{ $vacancy->employment_type->label() }}</x-badge>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center justify-between gap-3 sm:flex-col sm:items-end">
            <p class="text-2xl font-semibold tracking-tight text-ink">
                {{ $match->score }}<span class="text-sm text-ink-muted">%</span>
            </p>
            <x-badge :variant="$match->bandVariant()">{{ $match->bandLabel() }}</x-badge>
        </div>
    </div>
</a>
