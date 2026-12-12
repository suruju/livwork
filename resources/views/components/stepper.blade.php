@props([
    'steps' => [],
    'current' => 1,
])

<ol class="flex flex-wrap items-center gap-3" aria-label="{{ __('Progress') }}">
    @foreach ($steps as $index => $step)
        @php
            $number = $index + 1;
            $isComplete = $number < $current;
            $isCurrent = $number === $current;
        @endphp

        <li class="flex items-center gap-2" @if ($isCurrent) aria-current="step" @endif>
            <span @class([
                'grid h-8 w-8 place-items-center rounded-full text-xs font-semibold ring-1 ring-inset',
                'bg-brand-600 text-white ring-brand-200' => $isCurrent,
                'bg-brand-50 text-brand-700 ring-brand-200' => $isComplete,
                'bg-panel-strong text-ink-muted ring-line' => ! $isCurrent && ! $isComplete,
            ])>
                @if ($isComplete)
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="m4 10.5 4 4 8-9" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                @else
                    {{ $number }}
                @endif
            </span>

            <span @class([
                'text-sm font-medium',
                'text-ink' => $isCurrent,
                'text-brand-700' => $isComplete,
                'text-ink-muted' => ! $isCurrent && ! $isComplete,
            ])>
                {{ $step }}
            </span>
        </li>

        @if (! $loop->last)
            <li aria-hidden="true" class="hidden h-px w-8 bg-line sm:block"></li>
        @endif
    @endforeach
</ol>
