@props([
    'variant' => 'neutral',
])

@php
    $variants = [
        'neutral' => 'bg-panel-strong text-ink-muted ring-1 ring-inset ring-line',
        'brand' => 'bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-200',
        'success' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200',
        'warning' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200',
        'danger' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200',
        'info' => 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-200',
        'violet' => 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-200',
        'orange' => 'bg-orange-50 text-orange-700 ring-1 ring-inset ring-orange-200',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium '.($variants[$variant] ?? $variants['neutral'])]) }}>
    {{ $slot }}
</span>
