<x-layouts.admin :title="__('Review listing')" :heading="__('Review housing listing')">
    <div class="space-y-6">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card :title="$property->title">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge :variant="$property->status->badgeVariant()">{{ $property->status->label() }}</x-badge>
                        @if ($property->accommodation_category)
                            <x-badge variant="violet">{{ $property->accommodation_category->label() }}</x-badge>
                        @endif
                        <x-badge>{{ $property->property_type->label() }}</x-badge>
                        <x-badge>{{ $property->room_type->label() }}</x-badge>
                        @if ($property->bills_included)
                            <x-badge variant="success">{{ __('Bills included') }}</x-badge>
                        @endif
                    </div>

                    <p class="mt-4 text-sm leading-6 text-ink-muted">{{ $property->summary }}</p>
                    <div class="mt-4 whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $property->description }}</div>

                    <dl class="mt-6 grid gap-4 border-t border-line/80 pt-5 text-sm sm:grid-cols-2">
                        <div><dt class="text-ink-muted">{{ __('Area / city / country') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ collect([$property->address_area, $property->city, $property->country])->filter()->join(', ') }}</dd></div>
                        <div><dt class="text-ink-muted">{{ __('Monthly rent') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->rentLabel() }}</dd></div>
                        @if ($property->weekly_rent !== null)
                            <div><dt class="text-ink-muted">{{ __('Weekly rent') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->moneyLabel($property->weekly_rent) }}</dd></div>
                        @endif
                        @if ($property->daily_rent !== null)
                            <div><dt class="text-ink-muted">{{ __('Daily rent') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->moneyLabel($property->daily_rent) }}</dd></div>
                        @endif
                        <div><dt class="text-ink-muted">{{ __('Deposit') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->moneyLabel($property->deposit) }}</dd></div>
                        <div><dt class="text-ink-muted">{{ __('Available from') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->available_from->format('j M Y') }}{{ $property->available_until ? ' – '.$property->available_until->format('j M Y') : '' }}</dd></div>
                        <div><dt class="text-ink-muted">{{ __('Minimum stay') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ trans_choice(':count month|:count months', $property->minimum_stay_months) }}</dd></div>
                        @if ($property->maximum_stay_months)
                            <div><dt class="text-ink-muted">{{ __('Maximum stay') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ trans_choice(':count month|:count months', $property->maximum_stay_months) }}</dd></div>
                        @endif
                        <div><dt class="text-ink-muted">{{ __('Max guests / bedrooms / bathrooms') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->max_guests }} / {{ $property->bedrooms ?? '—' }} / {{ $property->bathrooms ?? '—' }}</dd></div>
                        <div><dt class="text-ink-muted">{{ __('Available rooms') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->available_rooms ?? '—' }}</dd></div>
                        <div><dt class="text-ink-muted">{{ __('Advance booking') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->advance_booking_allowed ? __('Allowed up to :months months', ['months' => $property->max_advance_booking_months ?? '—']) : __('Not allowed') }}</dd></div>
                        @if ($property->area_dimension)
                            <div><dt class="text-ink-muted">{{ __('Area / dimensions') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->area_dimension }}</dd></div>
                        @endif
                        <div><dt class="text-ink-muted">{{ __('Submitted') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->submitted_at?->format('j M Y') ?? __('Not submitted') }}</dd></div>
                        <div><dt class="text-ink-muted">{{ __('Reviewed') }}</dt><dd class="mt-0.5 font-medium text-ink">{{ $property->reviewed_at?->format('j M Y') ?? '—' }}{{ $property->reviewedBy ? ' · '.$property->reviewedBy->email : '' }}</dd></div>
                    </dl>

                    @if ($property->review_reason)
                        <x-alert type="warning" class="mt-5">{{ __('Last review note: :reason', ['reason' => $property->review_reason]) }}</x-alert>
                    @endif
                </x-card>

                @if ($property->images->isNotEmpty())
                    <x-card :title="__('Photos')" :description="__('Media review — the first photo is the public cover.')">
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($property->images as $image)
                                <div class="relative overflow-hidden rounded-xl border border-line">
                                    <img src="{{ $image->url }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">
                                    @if ($loop->first)
                                        <span class="absolute left-2 top-2 rounded-full bg-panel/90 px-2 py-1 text-[11px] font-semibold text-ink">{{ __('Cover') }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                <x-card :title="__('Submission history')" :description="__('Every review and status change recorded for this listing.')">
                    @forelse ($property->submissionHistory as $entry)
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line/70 py-3 text-sm last:border-0">
                            <div>
                                <p class="font-medium text-ink">{{ $entry->action }}</p>
                                <p class="mt-0.5 text-ink-muted">{{ $entry->from_status ?? '—' }} → {{ $entry->to_status ?? '—' }}{{ $entry->reason ? ' · '.$entry->reason : '' }}</p>
                            </div>
                            <p class="text-xs text-ink-muted">{{ $entry->actor?->email ?? __('System') }} · {{ $entry->created_at->format('j M Y H:i') }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted">{{ __('No review history yet.') }}</p>
                    @endforelse
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Host')" :description="__('The verified host account that owns this listing.')">
                    <p class="font-semibold text-ink">{{ $property->hostProfile?->user?->name }}</p>
                    <p class="mt-1 text-sm text-ink-muted">{{ $property->hostProfile?->user?->email }}</p>
                    <p class="mt-1 text-sm text-ink-muted">{{ __('Host verified: :state', ['state' => $property->hostProfile?->user?->isVerifiedHost() ? __('Yes') : __('No')]) }}</p>
                    <div class="mt-4">
                        <x-button :href="route('admin.users.show', $property->hostProfile->user)" variant="secondary" class="w-full">{{ __('View host account') }}</x-button>
                    </div>
                </x-card>

                <x-card :title="__('Reservation and protection')" :description="__('Platform-determined reservation eligibility and the owner commitment on record.')">
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Protected reservation eligible') }}</dt>
                            <dd>{{ $property->isProtectionEligible() ? __('Yes') : __('No') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Accepts reservations') }}</dt>
                            <dd>{{ $property->accepts_reservations ? __('Yes') : __('No') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Owner commitment') }}</dt>
                            <dd>{{ $property->protection_agreement_accepted_at ? $property->protection_agreement_accepted_at->format('j M Y') : __('Not recorded') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Cancellation policy') }}</dt>
                            <dd>{{ $property->cancellation_policy?->label() ?? '—' }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card :title="__('Listing completeness')" :description="__('Required information still missing before this listing is complete.')">
                    @if (($completenessMissing ?? []) === [])
                        <x-alert type="success">{{ __('This listing is complete.') }}</x-alert>
                    @else
                        <ul class="list-disc space-y-1 pl-5 text-sm text-ink">
                            @foreach ($completenessMissing as $missingItem)
                                <li>{{ $missingItem }}</li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                <x-card :title="__('Review actions')" :description="__('Approving publishes the listing. Rejection and change requests require a reason the host will see.')">
                    <div class="space-y-5">
                        @if ($property->status === \App\Enums\PropertyStatus::PendingReview)
                            <form method="POST" action="{{ route('admin.properties.approve', $property) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" class="w-full">{{ __('Approve and publish') }}</x-button>
                            </form>

                            <form method="POST" action="{{ route('admin.properties.reject', $property) }}" class="space-y-3 border-t border-line/80 pt-5">
                                @csrf
                                @method('PATCH')
                                <x-textarea name="reason" :label="__('Rejection reason')" :rows="3" required maxlength="2000" placeholder="{{ __('Explain what must change before this listing can be approved.') }}" />
                                <x-button type="submit" variant="danger" class="w-full">{{ __('Reject listing') }}</x-button>
                            </form>

                            <form method="POST" action="{{ route('admin.properties.requestChanges', $property) }}" class="space-y-3 border-t border-line/80 pt-5">
                                @csrf
                                @method('PATCH')
                                <x-textarea name="reason" :label="__('Information requested')" :rows="3" required maxlength="2000" placeholder="{{ __('Ask the host for the missing information.') }}" />
                                <x-button type="submit" variant="secondary" class="w-full">{{ __('Request additional information') }}</x-button>
                            </form>
                        @elseif ($property->status === \App\Enums\PropertyStatus::Suspended)
                            <form method="POST" action="{{ route('admin.properties.reactivate', $property) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" class="w-full">{{ __('Reactivate and publish') }}</x-button>
                            </form>
                        @elseif ($property->status === \App\Enums\PropertyStatus::Published)
                            <form method="POST" action="{{ route('admin.properties.suspend', $property) }}" class="space-y-3">
                                @csrf
                                @method('PATCH')
                                <x-textarea name="reason" :label="__('Suspension reason (optional)')" :rows="3" maxlength="2000" />
                                <x-button type="submit" variant="danger" class="w-full">{{ __('Suspend listing') }}</x-button>
                            </form>
                        @else
                            <p class="text-sm text-ink-muted">{{ __('This listing is not awaiting review. It can be acted on again after the host resubmits it.') }}</p>
                        @endif
                    </div>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.admin>
