@props([
    'type' => 'info',
    'title' => null,
])

@php
    $variants = [
        'info' => 'border-sky-200 bg-sky-50 text-sky-800',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'danger' => 'border-rose-200 bg-rose-50 text-rose-800',
    ];

    $dots = [
        'info' => 'bg-sky-500',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
    ];
@endphp

<div role="{{ $type === 'danger' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'flex gap-3 rounded-xl border px-4 py-3 text-sm '.($variants[$type] ?? $variants['info'])]) }}>
    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $dots[$type] ?? $dots['info'] }}"></span>

    <div class="space-y-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif

        <div>{{ $slot }}</div>
    </div>
</div>
