@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-2xl border border-line bg-panel shadow-card']) }}>
    <table class="min-w-full divide-y divide-line text-left text-sm">
        @if ($headers !== [])
            <thead class="bg-panel-strong/60">
                <tr>
                    @foreach ($headers as $header)
                        <th scope="col" class="whitespace-nowrap px-4 py-3 text-xs font-semibold uppercase tracking-wide text-ink-muted">
                            {{ $header }}
                        </th>
                    @endforeach
                </tr>
            </thead>
        @endif

        <tbody class="divide-y divide-line/70">
            {{ $slot }}
        </tbody>
    </table>
</div>
