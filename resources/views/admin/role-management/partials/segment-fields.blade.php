@props([
    'currentSegments' => [],
])

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($segmentOptions as $segmentValue => $segmentLabel)
        <x-select name="segments[{{ $segmentValue }}]" :label="$segmentLabel">
            @foreach ($levelOptions as $levelValue => $levelLabel)
                <option value="{{ $levelValue }}" @selected(old('segments.'.$segmentValue, $currentSegments[$segmentValue] ?? 'none') === $levelValue)>{{ $levelLabel }}</option>
            @endforeach
        </x-select>
    @endforeach
</div>
