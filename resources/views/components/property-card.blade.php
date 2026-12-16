@props([
    'property',
])

@php
    $cover = $property->images->first();
@endphp

<a href="{{ route('housing.show', $property) }}" class="group block overflow-hidden rounded-2xl border border-line bg-panel shadow-card transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-lg">
    <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br from-brand-100 via-panel-strong to-panel">
        @if ($cover)
            <img src="{{ $cover->url }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
        @else
            <div class="flex h-full items-center justify-center">
                <span class="text-sm font-semibold text-brand-700">{{ __('LivWork housing') }}</span>
            </div>
        @endif

        <div class="absolute left-3 top-3 flex flex-wrap items-center gap-2">
            @if ($property->isReserved())
                <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 px-3.5 py-1.5 text-xs font-bold tracking-widest text-white uppercase shadow-lg ring-2 ring-white/70">
                    <span class="h-2 w-2 rounded-full bg-white" aria-hidden="true"></span>
                    {{ __('Reserved') }}
                </span>
            @endif
            <x-badge variant="brand">{{ $property->room_type->label() }}</x-badge>
            @if ($property->bills_included)
                <x-badge variant="success">{{ __('Bills included') }}</x-badge>
            @endif
        </div>
    </div>

    <div class="p-5">
        <p class="text-xs font-medium text-ink-muted">{{ $property->city }}, {{ $property->country }}</p>
        <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink transition group-hover:text-brand-700">{{ $property->title }}</h2>
        <p class="mt-2 line-clamp-2 text-sm leading-6 text-ink-muted">{{ $property->summary }}</p>

        <div class="mt-4 flex flex-wrap gap-2">
            @if ($property->accommodation_category)
                <x-badge variant="violet">{{ $property->accommodation_category->label() }}</x-badge>
            @endif
            <x-badge>{{ $property->property_type->label() }}</x-badge>
            @if ($property->bedrooms)
                <x-badge>{{ trans_choice(':count bedroom|:count bedrooms', $property->bedrooms) }}</x-badge>
            @endif
            @if ($property->area_dimension)
                <x-badge>{{ $property->area_dimension }}</x-badge>
            @endif
        </div>

        <div class="mt-5 flex items-end justify-between gap-4 border-t border-line/80 pt-4">
            <div>
                <p class="text-lg font-semibold text-ink">{{ $property->rentLabel() }}</p>
                <p class="mt-1 text-xs text-ink-muted">{{ __('Available :date', ['date' => $property->available_from->format('j M Y')]) }}</p>
            </div>

            <span class="text-sm font-semibold text-brand-700">{{ __('View home') }}</span>
        </div>
    </div>
</a>
