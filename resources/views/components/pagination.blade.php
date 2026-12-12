@props([
    'paginator',
])

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination navigation') }}" class="flex flex-col gap-3 rounded-2xl border border-line bg-panel px-4 py-3 text-sm shadow-card sm:flex-row sm:items-center sm:justify-between">
        <p class="text-ink-muted">
            {{ __('Showing :first to :last of :total', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
        </p>

        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg border border-line/60 px-3 py-1.5 text-ink-muted/40">{{ __('Previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="rounded-lg border border-line px-3 py-1.5 text-ink-muted transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800">
                    {{ __('Previous') }}
                </a>
            @endif

            <span class="px-2 text-ink-muted">
                {{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="rounded-lg border border-line px-3 py-1.5 text-ink-muted transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800">
                    {{ __('Next') }}
                </a>
            @else
                <span class="rounded-lg border border-line/60 px-3 py-1.5 text-ink-muted/40">{{ __('Next') }}</span>
            @endif
        </div>
    </nav>
@endif
