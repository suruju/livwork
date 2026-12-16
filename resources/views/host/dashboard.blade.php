<x-layouts.app :title="__('Host dashboard')">
    <div class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-80 bg-gradient-to-b from-brand-50/80 via-brand-50/30 to-transparent"></div>

        <div class="relative mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="brand">{{ __('Host') }}</x-badge>
                        <x-badge variant="success">{{ __('Verified') }}</x-badge>
                    </div>
                    <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Welcome students into a safe landing.') }}</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Manage your rooms, keep availability current, and help students compare safe housing before they arrive.') }}</p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-button :href="route('host.inquiries.index')" variant="secondary">{{ __('Inquiries') }}</x-button>
                    <x-button :href="route('host.reservations.index')" variant="secondary">{{ __('Reservations') }}</x-button>
                    <x-button :href="route('host.profile.edit')" variant="secondary">{{ __('Host profile') }}</x-button>
                    <x-button :href="route('host.properties.create')">{{ __('Add property') }}</x-button>
                </div>
            </header>

            @if ($profileIncomplete)
                <x-alert type="warning" :title="__('Finish your host profile')" class="mt-6">
                    {{ __('Add your contact details, city, languages, and a short introduction so students know who they are staying with.') }}
                    <a href="{{ route('host.profile.edit') }}" class="ml-1 font-semibold underline underline-offset-2">{{ __('Complete profile') }}</a>
                </x-alert>
            @endif

            @if ($totalCount === 0)
                <x-alert type="info" :title="__('Create your first listing')" class="mt-6">
                    {{ __('Add the essentials, upload a few photos, and publish when the room is ready for student inquiries.') }}
                </x-alert>
            @endif

            <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <x-stat-card :label="__('Live listings')" :value="$liveCount" :description="__('Visible on the public housing board')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="m3.5 8.5 6.5-5 6.5 5v8h-13v-8Z" stroke-linejoin="round" />
                            <path d="M8 16.5v-5h4v5" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :href="route('host.inquiries.index')" :label="__('Open inquiries')" :value="$openInquiryCount" :description="__('Pending or in review')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 4.5h12v8H8.5L5 15.5v-3H4v-8Z" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :href="route('host.reservations.index')" :label="__('Pending reservations')" :value="$pendingReservationCount" :description="__('Requests waiting for your reply')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :label="__('Drafts')" :value="$draftCount" :description="__('Rooms still being prepared')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M5 3.5h7l3 3v10H5v-13Z" stroke-linejoin="round" />
                            <path d="M12 3.5v3h3" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>

                <x-stat-card :label="__('Total listings')" :value="$totalCount" :description="__('Everything in your host workspace')">
                    <x-slot:icon>
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M3.5 6.5h13v9h-13v-9ZM3.5 10h13" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-slot:icon>
                </x-stat-card>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <x-card :title="__('Recent listings')" :description="__('Your latest rooms and availability.')">
                        @if ($recentProperties->isEmpty())
                            <x-empty-state :title="__('No listings yet')" :description="__('Create a property to start building your housing inventory.')">
                                <x-slot:action>
                                    <x-button :href="route('host.properties.create')">{{ __('Add your first property') }}</x-button>
                                </x-slot:action>
                            </x-empty-state>
                        @else
                            <div class="space-y-3">
                                @foreach ($recentProperties as $property)
                                    @php
                                        $cover = $property->images->first();
                                    @endphp

                                    <a href="{{ route('host.properties.edit', $property) }}" class="flex flex-col gap-3 rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-panel-strong/70 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="flex min-w-0 items-center gap-3">
                                            @if ($cover)
                                                <img src="{{ $cover->url }}" alt="{{ $property->title }}" class="h-14 w-14 shrink-0 rounded-xl object-cover" loading="lazy">
                                            @else
                                                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-brand-100 text-xs font-semibold text-brand-700 ring-1 ring-inset ring-brand-200">
                                                    {{ mb_strtoupper(mb_substr($property->title, 0, 2)) }}
                                                </span>
                                            @endif

                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-ink">{{ $property->title }}</p>
                                                <p class="mt-1 text-sm text-ink-muted">{{ $property->city }}, {{ $property->country }}</p>
                                                <div class="mt-2 flex flex-wrap gap-2">
                                                    <x-badge :variant="$property->status->badgeVariant()">{{ $property->status->label() }}</x-badge>
                                                    @if ($property->isReserved())
                                                        <x-badge variant="danger">{{ __('Reserved') }}</x-badge>
                                                    @endif
                                                    <x-badge>{{ trans_choice(':count photo|:count photos', $property->images->count()) }}</x-badge>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="shrink-0 text-sm text-ink-muted sm:text-right">
                                            <p class="font-semibold text-ink">{{ $property->rentLabel() }}</p>
                                            <p class="mt-1">{{ __('Available :date', ['date' => $property->available_from->format('j M Y')]) }}</p>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        <x-slot:footer>
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-xs text-ink-muted">{{ __('Only published listings appear publicly.') }}</p>
                                <x-button :href="route('host.properties.index')" variant="secondary">{{ __('Manage all listings') }}</x-button>
                            </div>
                        </x-slot:footer>
                    </x-card>
                </div>

                <div class="space-y-6">
                    <x-card :title="__('Host checklist')" :description="__('The essentials for a trustworthy listing.')">
                        <ul class="space-y-4 text-sm">
                            <li class="flex gap-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full {{ $profileIncomplete ? 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' }}">
                                    {{ $profileIncomplete ? '!' : '✓' }}
                                </span>
                                <div>
                                    <p class="font-medium text-ink">{{ __('Host profile') }}</p>
                                    <p class="mt-1 text-ink-muted">{{ $profileIncomplete ? __('Add your contact details and introduction.') : __('Your public host details are ready.') }}</p>
                                </div>
                            </li>

                            <li class="flex gap-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full {{ $totalCount > 0 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200' }}">
                                    {{ $totalCount > 0 ? '✓' : '!' }}
                                </span>
                                <div>
                                    <p class="font-medium text-ink">{{ __('Create a listing') }}</p>
                                    <p class="mt-1 text-ink-muted">{{ $totalCount > 0 ? __('You have a room in the workspace.') : __('Describe the room, cost, and house rules.') }}</p>
                                </div>
                            </li>

                            <li class="flex gap-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full {{ $liveCount > 0 ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200' }}">
                                    {{ $liveCount > 0 ? '✓' : '!' }}
                                </span>
                                <div>
                                    <p class="font-medium text-ink">{{ __('Publish when ready') }}</p>
                                    <p class="mt-1 text-ink-muted">{{ $liveCount > 0 ? __('Students can discover your room now.') : __('Publish after adding photos and availability.') }}</p>
                                </div>
                            </li>
                        </ul>
                    </x-card>

                    <x-card :title="__('Recent inquiries')" :description="__('Students waiting for your reply.')">
                        @if ($recentInquiries->isEmpty())
                            <p class="text-sm leading-6 text-ink-muted">{{ __('No inquiries yet. Publish a room so students can find it and start a conversation.') }}</p>

                            <div class="mt-4">
                                <x-button :href="route('host.properties.index')" variant="secondary" class="w-full">{{ __('Manage listings') }}</x-button>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($recentInquiries as $inquiry)
                                    <a href="{{ route('host.inquiries.show', $inquiry) }}" class="block rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-panel-strong/70">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-ink">{{ $inquiry->studentProfile->user->name }}</p>
                                                <p class="mt-1 truncate text-sm text-ink-muted">{{ $inquiry->property->title }}</p>
                                            </div>

                                            <div class="flex shrink-0 flex-wrap justify-end gap-2">
                                                @if (in_array($inquiry->property_id.'-'.$inquiry->student_profile_id, $reservedInquiryKeys, true))
                                                    <x-badge variant="danger">{{ __('Reserved') }}</x-badge>
                                                @endif
                                                <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
                                            </div>
                                        </div>

                                        <p class="mt-2 text-xs text-ink-muted">{{ __('Move-in :date', ['date' => $inquiry->move_in_date->format('j M Y')]) }}</p>
                                    </a>
                                @endforeach
                            </div>

                            <x-button :href="route('host.inquiries.index')" variant="secondary" class="mt-4 w-full">{{ __('View all inquiries') }}</x-button>
                        @endif
                    </x-card>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
