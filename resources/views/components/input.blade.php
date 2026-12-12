@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => null,
    'hint' => null,
])

@php
    $id = $attributes->get('id', $name);
    $hasError = $errors->has($name);
    $describedBy = $hasError ? "{$id}-error" : ($hint ? "{$id}-hint" : null);
    $border = $hasError
        ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20'
        : 'border-line focus:border-brand-500 focus:ring-brand-500/20';
@endphp

<div class="space-y-2">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-ink">{{ $label }}</label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password')
            value="{{ old($name, $value) }}"
        @endif
        @if ($hasError)
            aria-invalid="true"
        @endif
        @if ($describedBy)
            aria-describedby="{{ $describedBy }}"
        @endif
        {{ $attributes->except(['id', 'name', 'type', 'value'])->merge([
            'class' => 'block w-full rounded-xl border bg-panel px-3.5 py-2.5 text-sm text-ink shadow-sm outline-none transition placeholder:text-ink-muted/50 focus:ring-2 '.$border,
        ]) }}
    >

    @if ($hasError)
        <p id="{{ $id }}-error" class="text-sm text-rose-600">{{ $errors->first($name) }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="text-xs text-ink-muted">{{ $hint }}</p>
    @endif
</div>
