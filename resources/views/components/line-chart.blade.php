@props([
    'months' => [],
    'series' => [],
    'currencySymbol' => '',
])

@php
    $palette = ['#059669', '#e11d48', '#0284c7', '#d97706'];
    $count = count($months);
    $maxValue = 1;

    foreach ($series as $item) {
        $values = $item['values'] ?? [];
        if ($values !== []) {
            $maxValue = max($maxValue, (float) max($values));
        }
    }

    $chartWidth = 720;
    $chartHeight = 260;
    $padLeft = 48;
    $padRight = 16;
    $padTop = 16;
    $padBottom = 36;
    $plotWidth = $chartWidth - $padLeft - $padRight;
    $plotHeight = $chartHeight - $padTop - $padBottom;
    $stepX = $count > 1 ? $plotWidth / ($count - 1) : 0;
    $baseline = $padTop + $plotHeight;
    $gridFractions = [1, 0.75, 0.5, 0.25, 0];

    $renderedSeries = collect($series)->values()->map(function (array $item, int $index) use ($months, $count, $maxValue, $padLeft, $padTop, $plotHeight, $stepX, $baseline, $palette): array {
        $values = array_values($item['values'] ?? []);
        $coords = [];

        foreach ($months as $monthIndex => $label) {
            $value = (float) ($values[$monthIndex] ?? 0);
            $coords[] = [
                'x' => $padLeft + ($stepX * $monthIndex),
                'y' => round($padTop + $plotHeight - (($value / $maxValue) * $plotHeight), 2),
                'label' => $label,
            ];
        }

        $points = collect($coords)->map(fn (array $coord): string => $coord['x'].','.$coord['y'])->implode(' ');

        return [
            'label' => $item['label'] ?? __('Series'),
            'total' => $item['total'] ?? null,
            'color' => $item['color'] ?? $palette[$index] ?? '#059669',
            'coords' => $coords,
            'points' => $points,
            'area' => $points !== ''
                ? 'M '.$padLeft.','.$baseline.' L '.str_replace(' ', ' L ', $points).' L '.($padLeft + ($stepX * max(0, $count - 1))).','.$baseline.' Z'
                : '',
        ];
    });
@endphp

<div {{ $attributes }}>
    <div class="overflow-x-auto">
        <svg
            viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}"
            class="h-auto w-full min-w-[34rem]"
            role="img"
            aria-label="{{ __('Line chart') }}"
        >
            @foreach ($gridFractions as $fraction)
                @php
                    $gridY = round($padTop + ($plotHeight * (1 - $fraction)), 2);
                @endphp

                <line x1="{{ $padLeft }}" y1="{{ $gridY }}" x2="{{ $chartWidth - $padRight }}" y2="{{ $gridY }}" stroke="#e5e7eb" stroke-width="1" />
                <text x="{{ $padLeft - 8 }}" y="{{ $gridY + 4 }}" text-anchor="end" class="fill-current text-ink-muted" font-size="10">
                    {{ $currencySymbol }}{{ number_format($maxValue * $fraction, 0) }}
                </text>
            @endforeach

            @foreach ($renderedSeries as $index => $item)
                @if ($index === 0 && $item['points'] !== '')
                    <path d="{{ $item['area'] }}" fill="{{ $item['color'] }}" fill-opacity="0.12" />
                @endif

                @if ($item['points'] !== '')
                    <polyline points="{{ $item['points'] }}" fill="none" stroke="{{ $item['color'] }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />

                    @foreach ($item['coords'] as $coord)
                        <circle cx="{{ $coord['x'] }}" cy="{{ $coord['y'] }}" r="3" fill="{{ $item['color'] }}" />
                    @endforeach
                @endif
            @endforeach

            @foreach ($months as $monthIndex => $label)
                <text x="{{ round($padLeft + ($stepX * $monthIndex), 2) }}" y="{{ $chartHeight - 12 }}" text-anchor="middle" class="fill-current text-ink-muted" font-size="10">
                    {{ $label }}
                </text>
            @endforeach
        </svg>
    </div>

    @if ($renderedSeries->isNotEmpty())
        <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-ink-muted">
            @foreach ($renderedSeries as $item)
                <li class="inline-flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $item['color'] }}" aria-hidden="true"></span>
                    <span>{{ $item['label'] }}</span>
                    @if ($item['total'])
                        <span class="font-semibold text-ink">{{ $item['total'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
