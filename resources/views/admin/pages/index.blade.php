<x-layouts.admin :title="__('Pages')" :heading="__('Page management')">
    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card :href="route('admin.pages.index')" :label="__('All pages')" :value="number_format($publishedCount + $draftCount)" :description="__('Every managed page')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M5 3h7l3 3v11H5V3Z" stroke-linejoin="round" />
                    <path d="M12 3v3h3M7.5 10h5M7.5 13h5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="emerald" :href="route('admin.pages.index', ['status' => 'published'])" :label="__('Published')" :value="number_format($publishedCount)" :description="__('Visible at /pages/{slug}')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="m6 10 2.5 2.5L14 7M10 2.5a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="amber" :href="route('admin.pages.index', ['status' => 'draft'])" :label="__('Drafts')" :value="number_format($draftCount)" :description="__('Not yet public')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="m6 10 2.5 2.5L14 7M10 2.5a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <x-card padding="p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-ink">{{ __('Pages') }}</h2>
                <p class="mt-1 text-sm text-ink-muted">{{ __('Create and edit public pages such as Privacy or Terms. Published pages appear at /pages/{slug}.') }}</p>
            </div>
            <x-button :href="route('admin.pages.create')">{{ __('New page') }}</x-button>
        </div>

        <form method="GET" action="{{ route('admin.pages.index') }}" class="mt-6 grid gap-3 sm:grid-cols-[1fr_auto_auto]">
            <x-input name="q" :label="__('Search')" :value="$filters['q'] ?? ''" :placeholder="__('Search by title or slug')" />
            <x-select name="status" :label="__('Status')">
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>
            <div class="flex items-end">
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
            </div>
        </form>

        @if ($pages->isEmpty())
            <div class="mt-6">
                <x-empty-state :title="__('No pages yet')" :description="__('Create your first page, write it with the rich-text editor, and publish it when it is ready.')">
                    <x-slot:action>
                        <x-button :href="route('admin.pages.create')">{{ __('Create a page') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="mt-6 space-y-4">
                @foreach ($pages as $managedPage)
                    <article @class([
                        'flex flex-wrap items-start gap-4 rounded-2xl border p-4 shadow-sm transition hover:border-brand-200 sm:p-5',
                        'border-emerald-200 bg-emerald-50/50' => $managedPage->isPublished(),
                        'border-line bg-panel-strong/40' => ! $managedPage->isPublished(),
                    ])>
                        <span @class([
                            'grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 ring-inset',
                            'bg-emerald-100 text-emerald-700 ring-emerald-200' => $managedPage->isPublished(),
                            'bg-amber-100 text-amber-700 ring-amber-200' => ! $managedPage->isPublished(),
                        ])>
                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M5 3h7l3 3v11H5V3Z" stroke-linejoin="round" />
                                <path d="M12 3v3h3M7.5 10h5M7.5 13h5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-ink">{{ $managedPage->title }}</h3>
                                <x-badge :variant="$managedPage->status->badgeVariant()">{{ $managedPage->status->label() }}</x-badge>
                            </div>
                            <p class="mt-1 truncate text-sm text-ink-muted">/pages/{{ $managedPage->slug }}</p>
                            <p class="mt-1 text-xs text-ink-muted">{{ __('Updated :date', ['date' => $managedPage->updated_at?->format('M j, Y')]) }}</p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            @if ($managedPage->isPublished())
                                <a href="{{ $managedPage->publicUrl() }}" class="grid h-9 w-9 place-items-center rounded-xl border border-line bg-panel text-ink-muted shadow-sm transition hover:border-brand-200 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500" aria-label="{{ __('View page') }}" title="{{ __('View page') }}">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M2.5 10S5 4.5 10 4.5 17.5 10 17.5 10 15 15.5 10 15.5 2.5 10 2.5 10Z" />
                                        <circle cx="10" cy="10" r="2.5" />
                                    </svg>
                                </a>
                            @endif

                            <a href="{{ route('admin.pages.edit', $managedPage) }}" class="grid h-9 w-9 place-items-center rounded-xl border border-line bg-panel text-ink-muted shadow-sm transition hover:border-brand-200 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500" aria-label="{{ __('Edit page') }}" title="{{ __('Edit page') }}">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="m13.5 3.5 3 3L8 15l-3.8.8L5 12l8.5-8.5Z" stroke-linejoin="round" />
                                </svg>
                            </a>

                            <form method="POST" action="{{ route('admin.pages.destroy', $managedPage) }}" onsubmit="return confirm('{{ __('Delete this page?') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="grid h-9 w-9 place-items-center rounded-xl border border-line bg-panel text-rose-600 shadow-sm transition hover:border-rose-200 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500" aria-label="{{ __('Delete page') }}" title="{{ __('Delete page') }}">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M3 5h14M7.5 5V3.5h5V5M5.5 5l.8 11h7.4l.8-11M8.5 8.5v4M11.5 8.5v4" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-6">
                <x-pagination :paginator="$pages" />
            </div>
        @endif
    </x-card>
</x-layouts.admin>
