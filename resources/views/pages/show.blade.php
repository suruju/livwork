<x-layouts.app :title="$page->title">
    <section class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-52 left-1/2 h-[32rem] w-[52rem] -translate-x-1/2 rounded-full bg-brand-100/70 blur-3xl"></div>
        </div>

        <div class="relative mx-auto w-full max-w-4xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
            <h1 class="text-4xl font-semibold tracking-tight text-ink sm:text-5xl">{{ $page->title }}</h1>

            @if ($page->updated_at)
                <p class="mt-4 text-sm text-ink-muted">{{ __('Last updated :date', ['date' => $page->updated_at->format('F j, Y')]) }}</p>
            @endif

            <div class="cms-content mt-10">
                {!! $contentHtml !!}
            </div>
        </div>
    </section>
</x-layouts.app>
