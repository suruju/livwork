@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas disabled:pointer-events-none disabled:opacity-50';

    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-button hover:bg-brand-700',
        'secondary' => 'border border-line bg-panel text-ink shadow-sm hover:border-brand-200 hover:bg-panel-strong/70',
        'ghost' => 'text-ink-muted hover:bg-panel-strong hover:text-ink',
        'danger' => 'bg-rose-600 text-white shadow-sm hover:bg-rose-700',
        'orange' => 'bg-orange-500 text-white shadow-sm hover:bg-orange-600',
        'violet' => 'bg-violet-600 text-white shadow-sm hover:bg-violet-700',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
