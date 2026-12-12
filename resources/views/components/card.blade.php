@props([
    'title' => null,
    'description' => null,
    'padding' => 'p-6',
    'tone' => 'default',
])

@php
    $tones = [
        'default' => 'border-line bg-panel',
        'brand' => 'border-brand-200/70 bg-brand-50',
        'emerald' => 'border-emerald-200/70 bg-emerald-50',
        'sky' => 'border-sky-200/70 bg-sky-50',
        'amber' => 'border-amber-200/70 bg-amber-50',
        'violet' => 'border-violet-200/70 bg-violet-50',
    ];

    $theme = $tones[$tone] ?? $tones['default'];
@endphp

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border shadow-card '.$theme]) }}>
    @if ($title || $description || isset($header))
        <div class="border-b border-line px-6 py-4">
            @isset($header)
                {{ $header }}
            @else
                @if ($title)
                    <h2 class="text-base font-semibold text-ink">{{ $title }}</h2>
                @endif

                @if ($description)
                    <p class="mt-1 text-sm text-ink-muted">{{ $description }}</p>
                @endif
            @endisset
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-line bg-panel-strong/40 px-6 py-4">
            {{ $footer }}
        </div>
    @endisset
</div>
