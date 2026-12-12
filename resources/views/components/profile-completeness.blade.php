@props([
    'score' => 0,
    'missing' => [],
])

@php
    $score = max(0, min(100, (int) $score));
@endphp

<x-card :title="__('Profile strength')" :description="__('Complete profiles rank better for jobs and housing matches.')">
    <div class="space-y-4">
        <div class="flex items-end justify-between gap-4">
            <p class="text-4xl font-semibold tracking-tight text-ink">{{ $score }}%</p>

            @if ($score >= 100)
                <x-badge variant="success">{{ __('Complete') }}</x-badge>
            @elseif ($score >= 60)
                <x-badge variant="brand">{{ __('Looking good') }}</x-badge>
            @else
                <x-badge variant="warning">{{ __('In progress') }}</x-badge>
            @endif
        </div>

        <div class="h-2 overflow-hidden rounded-full bg-panel-strong" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $score }}" aria-label="{{ __('Profile completion') }}">
            <div class="h-full rounded-full bg-brand-500 transition-all" style="width: {{ $score }}%"></div>

        </div>

        @if ($missing !== [])
            <div>
                <p class="text-sm font-medium text-ink">{{ __('Next steps') }}</p>
                <ul class="mt-2 space-y-2 text-sm text-ink-muted">
                    @foreach (array_slice($missing, 0, 5) as $item)
                        <li class="flex gap-2">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-brand-500"></span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @else
            <x-alert type="success">{{ __('Your profile is complete and ready for matching.') }}</x-alert>
        @endif
    </div>
</x-card>
