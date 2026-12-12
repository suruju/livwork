@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-line bg-panel px-6 py-12 text-center']) }}>
    <div class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z" stroke-linejoin="round" />
            <path d="m4 7.5 8 4.5 8-4.5M12 12v9" stroke-linejoin="round" />
        </svg>
    </div>

    <div class="space-y-1">
        <h3 class="text-base font-semibold text-ink">{{ $title }}</h3>

        @if ($description)
            <p class="mx-auto max-w-md text-sm text-ink-muted">{{ $description }}</p>
        @endif
    </div>

    @isset($action)
        <div>{{ $action }}</div>
    @endisset
</div>
