@props([
    'label',
    'value',
    'description' => null,
    'href' => null,
    'tone' => 'brand',
])

@php
    $tag = $href ? 'a' : 'div';

    $tones = [
        'brand' => [
            'card' => 'border-brand-100 bg-gradient-to-br from-brand-50 via-panel to-panel',
            'icon' => 'bg-brand-100 text-brand-700 ring-brand-200 group-hover:bg-brand-200/70',
        ],
        'emerald' => [
            'card' => 'border-emerald-100 bg-gradient-to-br from-emerald-50 via-panel to-panel',
            'icon' => 'bg-emerald-100 text-emerald-700 ring-emerald-200 group-hover:bg-emerald-200/70',
        ],
        'sky' => [
            'card' => 'border-sky-100 bg-gradient-to-br from-sky-50 via-panel to-panel',
            'icon' => 'bg-sky-100 text-sky-700 ring-sky-200 group-hover:bg-sky-200/70',
        ],
        'amber' => [
            'card' => 'border-amber-100 bg-gradient-to-br from-amber-50 via-panel to-panel',
            'icon' => 'bg-amber-100 text-amber-700 ring-amber-200 group-hover:bg-amber-200/70',
        ],
        'violet' => [
            'card' => 'border-violet-100 bg-gradient-to-br from-violet-50 via-panel to-panel',
            'icon' => 'bg-violet-100 text-violet-700 ring-violet-200 group-hover:bg-violet-200/70',
        ],
    ];

    $theme = $tones[$tone] ?? $tones['brand'];
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group block rounded-2xl border p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-lg '.$theme['card']]) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-medium text-ink-muted">{{ $label }}</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $value }}</p>
        </div>

        @isset($icon)
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl ring-1 ring-inset transition {{ $theme['icon'] }}">
                {{ $icon }}
            </span>
        @endisset
    </div>

    @if ($description)
        <p class="mt-3 text-xs leading-5 text-ink-muted">{{ $description }}</p>
    @endif
</{{ $tag }}>
