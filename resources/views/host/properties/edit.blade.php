<x-layouts.app :title="__('Edit :property', ['property' => $property->title])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand">{{ __('Host') }}</x-badge>
                    <x-badge :variant="$property->status->badgeVariant()">{{ $property->status->label() }}</x-badge>
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Edit :property', ['property' => $property->title]) }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Keep room details, costs, and availability accurate so students can plan with confidence.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($property->isListed())
                    <x-button :href="route('housing.show', $property)" variant="secondary">{{ __('View public listing') }}</x-button>
                @else
                    <x-button :href="route('host.properties.preview', $property)" variant="secondary">{{ __('Preview listing') }}</x-button>
                @endif
                <x-button :href="route('host.properties.index')" variant="secondary">{{ __('All listings') }}</x-button>
                <x-button :href="route('host.properties.create')">{{ __('Add property') }}</x-button>
            </div>
        </header>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @include('host.properties.partials.form', [
                    'action' => route('host.properties.update', $property),
                    'method' => 'PUT',
                    'submitLabel' => __('Save changes'),
                ])
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Listing completeness')" :description="__('Required information before you can submit this listing for review. Optional fields are never required.')">
                    @if ($completenessMissing === [])
                        <x-alert type="success">{{ __('This listing is complete and ready to submit for review.') }}</x-alert>
                    @else
                        <p class="text-sm text-ink-muted">{{ __('Still to add:') }}</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-ink">
                            @foreach ($completenessMissing as $missingItem)
                                <li>{{ $missingItem }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @error('completeness')
                        <p class="mt-3 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </x-card>

                <x-card :title="__('Listing status')" :description="__('Only approved (published) listings appear on the public housing board.')">
                    @if (in_array($property->status, [\App\Enums\PropertyStatus::Rejected, \App\Enums\PropertyStatus::ChangesRequested], true) && $property->review_reason)
                        <x-alert type="warning" class="mb-4">{{ __('Admin feedback: :reason', ['reason' => $property->review_reason]) }}</x-alert>
                    @endif                    <div class="flex items-center justify-between gap-4">
                        <span class="text-sm text-ink-muted">{{ __('Current status') }}</span>
                        <x-badge :variant="$property->status->badgeVariant()">{{ $property->status->label() }}</x-badge>
                    </div>

                    <dl class="mt-5 space-y-3 border-t border-line/80 pt-5 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Created') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->created_at->format('j M Y') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Published') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->published_at?->format('j M Y') ?? __('Not yet') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Closed') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->closed_at?->format('j M Y') ?? __('—') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Submitted') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->submitted_at?->format('j M Y') ?? __('Not yet') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Last reviewed') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->reviewed_at?->format('j M Y') ?? __('—') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 border-t border-line/80 pt-5">
                        @if ($property->status === \App\Enums\PropertyStatus::Published)
                            <form method="POST" action="{{ route('host.properties.close', $property) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="secondary" class="w-full">{{ __('Close listing') }}</x-button>
                            </form>
                            <p class="mt-2 text-xs leading-5 text-ink-muted">{{ __('Close the listing when the room is no longer available.') }}</p>
                        @elseif ($property->status === \App\Enums\PropertyStatus::PendingReview)
                            <x-alert type="info">{{ __('This listing is waiting for admin review. It is not visible publicly yet.') }}</x-alert>
                        @elseif ($property->status === \App\Enums\PropertyStatus::Suspended)
                            <x-alert type="warning">{{ __('This listing was suspended by an admin and is not visible publicly. Please contact LivWork support.') }}</x-alert>
                        @else
                            <form method="POST" action="{{ route('host.properties.submitReview', $property) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" class="w-full">{{ in_array($property->status, [\App\Enums\PropertyStatus::Draft, \App\Enums\PropertyStatus::Closed], true) ? __('Submit for review') : __('Resubmit for review') }}</x-button>
                            </form>
                            <p class="mt-2 text-xs leading-5 text-ink-muted">{{ __('Submitting sends this listing to an admin for review. It becomes public only after approval.') }}</p>
                        @endif
                    </div>
                </x-card>

                <x-card :title="__('Photos')" :description="__('The first photo is used as the listing cover.')">
                    @if ($property->images->isEmpty())
                        <p class="text-sm text-ink-muted">{{ __('No photos yet. Add a few clear images of the room and shared spaces.') }}</p>
                    @else
                        <div class="grid grid-cols-2 gap-3">
                            @foreach ($property->images as $image)
                                <div class="group relative overflow-hidden rounded-xl border border-line bg-panel-strong/40">
                                    <img src="{{ $image->url }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">

                                    @if ($loop->first)
                                        <span class="absolute left-2 top-2 rounded-full bg-panel/90 px-2 py-1 text-[11px] font-semibold text-ink">{{ __('Cover') }}</span>
                                    @else
                                        <form method="POST" action="{{ route('host.properties.photos.cover', [$property, $image]) }}" class="absolute bottom-2 left-2">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-full bg-panel/90 px-2.5 py-1 text-[11px] font-semibold text-ink transition hover:bg-panel" aria-label="{{ __('Set as cover photo') }}">{{ __('Set as cover') }}</button>
                                        </form>
                                    @endif

                                    <form method="POST" action="{{ route('host.properties.photos.destroy', [$property, $image]) }}" class="absolute right-2 top-2">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="grid h-7 w-7 place-items-center rounded-full bg-panel/90 text-sm font-semibold text-rose-600 transition hover:bg-rose-50" aria-label="{{ __('Remove photo') }}" onclick="return confirm('{{ __('Remove this photo?') }}')">
                                            ×
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('host.properties.photos.store', $property) }}"
                        enctype="multipart/form-data"
                        class="mt-5 space-y-3 border-t border-line/80 pt-5"
                        x-data="{ previews: [], dragOver: false }"
                        @dragover.prevent="dragOver = true"
                        @dragleave="dragOver = false"
                        @drop.prevent="dragOver = false; $refs.photosInput.files = $event.dataTransfer.files; previews = Array.from($event.dataTransfer.files).map(file => URL.createObjectURL(file))"
                    >
                        @csrf

                        <div class="rounded-xl border-2 border-dashed p-3 transition" :class="dragOver ? 'border-brand-400 bg-brand-50/60' : 'border-line'">
                            <label for="property-photos" class="block text-sm font-medium text-ink">{{ __('Add photos') }}</label>
                            <input
                                x-ref="photosInput"
                                id="property-photos"
                                type="file"
                                name="photos[]"
                                accept="image/jpeg,image/png,image/webp"
                                multiple
                                @change="previews = Array.from($event.target.files).map(file => URL.createObjectURL(file))"
                                class="mt-2 block w-full rounded-xl border border-line bg-panel px-3.5 py-2.5 text-sm text-ink-muted shadow-sm outline-none transition file:mr-4 file:rounded-lg file:border-0 file:bg-panel-strong file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-line/60 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
                            >
                            <p class="mt-2 text-xs text-ink-muted">{{ __('Drag and drop photos here, or choose files. Up to :max photos, 5 MB each. JPG, PNG, or WebP.', ['max' => config('livwork.property_photos.max_total')]) }}</p>

                            <div class="mt-3 grid grid-cols-3 gap-3" x-show="previews.length > 0">
                                <template x-for="preview in previews" :key="preview">
                                    <img :src="preview" alt="" class="aspect-[4/3] w-full rounded-lg object-cover ring-1 ring-line">
                                </template>
                            </div>
                        </div>

                        @error('photos')
                            <p class="text-sm text-rose-600">{{ $message }}</p>
                        @enderror

                        @error('photos.*')
                            <p class="text-sm text-rose-600">{{ $message }}</p>
                        @enderror

                        <x-button type="submit" variant="secondary" class="w-full">{{ __('Upload photos') }}</x-button>
                    </form>
                </x-card>

                <x-card :title="__('Danger zone')">
                    <p class="text-sm leading-6 text-ink-muted">{{ __('Deleting a listing removes it from the public board and cannot be undone.') }}</p>

                    <form method="POST" action="{{ route('host.properties.destroy', $property) }}" class="mt-4">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger" class="w-full" onclick="return confirm('{{ __('Delete this property? This cannot be undone.') }}')">
                            {{ __('Delete property') }}
                        </x-button>
                    </form>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
