<x-layouts.admin :title="__('Housing listings')" :heading="__('Housing listings')">
    <div class="space-y-6">
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('admin.properties.index', ['status' => 'pending_review']) }}" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 transition hover:bg-amber-100/70">
                <p class="text-sm text-amber-800">{{ __('Pending review') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $counts['pending'] }}</p>
            </a>
            <a href="{{ route('admin.properties.index', ['status' => 'published']) }}" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 transition hover:bg-emerald-100/70">
                <p class="text-sm text-emerald-800">{{ __('Published') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $counts['published'] }}</p>
            </a>
            <a href="{{ route('admin.properties.index', ['status' => 'rejected']) }}" class="rounded-2xl border border-rose-200 bg-rose-50 p-5 transition hover:bg-rose-100/70">
                <p class="text-sm text-rose-800">{{ __('Rejected') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $counts['rejected'] }}</p>
            </a>
            <a href="{{ route('admin.properties.index', ['status' => 'suspended']) }}" class="rounded-2xl border border-line bg-panel p-5 transition hover:bg-panel-strong/60">
                <p class="text-sm text-ink-muted">{{ __('Suspended') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $counts['suspended'] }}</p>
            </a>
        </section>

        <div class="flex flex-wrap gap-2">
            @foreach ([['pending_review', __('Pending review'), $counts['pending']], ['published', __('Published'), $counts['published']], ['draft', __('Drafts'), $counts['draft']], ['changes_requested', __('Changes requested'), $counts['changes_requested']], ['rejected', __('Rejected'), $counts['rejected']], ['suspended', __('Suspended'), $counts['suspended']], ['closed', __('Closed'), $counts['closed']], ['all', __('All listings'), null]] as [$value, $label, $count])
                <a href="{{ route('admin.properties.index', ['status' => $value]) }}" @class([
                    'inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-medium transition',
                    'bg-brand-600 text-white shadow-button' => $status === $value,
                    'border border-line bg-panel text-ink-muted hover:text-ink' => $status !== $value,
                ])>
                    {{ $label }}
                    @if ($count !== null)
                        <span @class([
                            'rounded-full px-2 py-0.5 text-xs font-semibold',
                            'bg-white/20 text-white' => $status === $value,
                            'bg-panel-strong text-ink-muted' => $status !== $value,
                        ])>{{ number_format($count) }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        <x-card :title="__('Listings')" :description="__('Review new submissions, follow up on rejected or changed listings, and suspend or reactivate published homes.')">
            @if ($properties->isEmpty())
                <x-empty-state :title="__('No listings in this view')" :description="__('Listings will appear here as hosts submit them for review.')" />
            @else
                <div class="space-y-3">
                    @foreach ($properties as $property)
                        @php $missingCount = count(app(\App\Services\Housing\ListingCompleteness::class)->missing($property)); @endphp
                        <article class="rounded-2xl border border-line bg-panel p-5 shadow-sm">
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.properties.show', $property) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $property->title }}</a>
                                        <x-badge :variant="$property->status->badgeVariant()">{{ $property->status->label() }}</x-badge>
                                        @if ($missingCount === 0)
                                            <x-badge variant="success">{{ __('Complete') }}</x-badge>
                                        @else
                                            <x-badge variant="warning">{{ trans_choice(':count item missing|:count items missing', $missingCount) }}</x-badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm text-ink-muted">{{ $property->city }}, {{ $property->country }} · {{ $property->rentLabel() }} · {{ trans_choice(':count photo|:count photos', $property->images_count) }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ __('Hosted by :host (:email)', ['host' => $property->hostProfile?->user?->name ?? __('Unknown'), 'email' => $property->hostProfile?->user?->email ?? '—']) }}</p>
                                </div>

                                <a href="{{ route('admin.properties.show', $property) }}" class="inline-flex h-9 items-center gap-2 rounded-lg border border-orange-200 bg-orange-50 px-3 text-sm font-medium text-orange-700 transition hover:bg-orange-100" title="{{ __('Review listing') }}" aria-label="{{ __('Review listing') }}">
                                    {{ __('Review') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">
                    <x-pagination :paginator="$properties" />
                </div>
            @endif
        </x-card>
    </div>
</x-layouts.admin>
