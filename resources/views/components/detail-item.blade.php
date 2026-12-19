@props([
    'label',
    'tone' => 'brand',
])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-100',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-100',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-100',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-100',
    ];

    $theme = $tones[$tone] ?? $tones['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-line/70 bg-panel-strong/30 p-3.5']) }}>
    <dt class="flex items-center gap-2.5 text-xs font-semibold text-ink-muted">
        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset {{ $theme }}" aria-hidden="true">
            {{ $icon }}
        </span>
        <span>{{ $label }}</span>
    </dt>
    <dd class="mt-2.5 break-words text-sm leading-6 font-medium text-ink">{{ $slot }}</dd>
</div>
