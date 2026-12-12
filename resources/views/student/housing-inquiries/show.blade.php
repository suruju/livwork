@php
    $property = $inquiry->property;
    $host = $property->hostProfile->user;
    $cover = $property->images->first();
@endphp

<x-layouts.app :title="__('Inquiry for :property', ['property' => $property->title])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('student.housing-inquiries.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">&larr;</span>
            {{ __('Back to housing inquiries') }}
        </a>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-2xl border border-line bg-panel p-6 shadow-card sm:p-8">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex min-w-0 gap-4">
                            @if ($cover)
                                <img src="{{ $cover->url }}" alt="{{ $property->title }}" class="h-16 w-16 shrink-0 rounded-2xl object-cover">
                            @else
                                <span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                                    {{ mb_strtoupper(mb_substr($property->title, 0, 2)) }}
                                </span>
                            @endif

                            <div class="min-w-0">
                                <p class="text-sm font-medium text-ink-muted">{{ $host->name }}</p>
                                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $property->title }}</h1>
                                <p class="mt-2 text-sm text-ink-muted">{{ $property->city }}, {{ $property->country }}</p>
                            </div>
                        </div>

                        <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
                    </div>
                </div>

                @if ($inquiry->status === \App\Enums\HousingInquiryStatus::Accepted)
                    <x-alert type="success" :title="__('Your inquiry was accepted')">
                        {{ __('The host has accepted your inquiry. They may contact you using the details in your student profile.') }}
                    </x-alert>
                @elseif ($inquiry->status === \App\Enums\HousingInquiryStatus::Declined)
                    <x-alert type="warning" :title="__('This room is not available for your dates')">
                        {{ __('You can keep browsing other rooms and send a new inquiry to a different host.') }}
                    </x-alert>
                @elseif ($inquiry->status === \App\Enums\HousingInquiryStatus::Withdrawn)
                    <x-alert type="info" :title="__('You withdrew this inquiry')">
                        {{ __('The host can still see the inquiry history, but you are no longer waiting for a reply.') }}
                    </x-alert>
                @endif

                <x-card :title="__('Your message')" :description="__('The note you sent to the host.')">
                    <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $inquiry->message }}</div>
                </x-card>

                <x-card :title="__('Host response')" :description="__('The host updates this when they review your inquiry.')">
                    @if ($inquiry->host_response)
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $inquiry->host_response }}</div>
                    @else
                        <p class="text-sm leading-6 text-ink-muted">{{ __('No response yet. Hosts are notified when you send an inquiry.') }}</p>
                    @endif
                </x-card>

                <x-card :title="__('Inquiry details')">
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-ink-muted">{{ __('Move-in date') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $inquiry->move_in_date->format('j M Y') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Length of stay') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ trans_choice(':count month|:count months', $inquiry->stay_months) }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Guests') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ trans_choice(':count guest|:count guests', $inquiry->guests) }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Sent') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $inquiry->created_at->format('j M Y, H:i') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Last update') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ ($inquiry->status_updated_at ?? $inquiry->created_at)->format('j M Y, H:i') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Inquiry number') }}</dt>
                            <dd class="mt-1 font-medium text-ink">#{{ $inquiry->id }}</dd>
                        </div>
                    </dl>
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Status')" :description="__('Hosts review inquiries in their dashboard.')">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                        <span class="text-sm text-ink-muted">{{ __('Current status') }}</span>
                        <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
                    </div>

                    @if ($inquiry->isWithdrawable())
                        <form method="POST" action="{{ route('student.housing-inquiries.withdraw', $inquiry) }}" class="mt-4">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" variant="danger" class="w-full">{{ __('Withdraw inquiry') }}</x-button>
                        </form>

                        <p class="mt-3 text-xs leading-5 text-ink-muted">{{ __('Withdrawing tells the host you are no longer interested in this room.') }}</p>
                    @endif
                </x-card>

                <x-card :title="__('Home summary')">
                    <p class="text-sm leading-6 text-ink-muted">{{ $property->summary }}</p>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Rent') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->rentLabel() }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Room type') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->room_type->label() }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Available from') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->available_from->format('j M Y') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5">
                        @if ($property->isListed())
                            <x-button :href="route('housing.show', $property)" variant="secondary" class="w-full">{{ __('View listing') }}</x-button>
                        @else
                            <p class="text-xs leading-5 text-ink-muted">{{ __('This listing is no longer public, but your inquiry history is still available.') }}</p>
                        @endif
                    </div>
                </x-card>

                <x-card :title="__('Your host')">
                    <div class="flex items-center gap-3">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand-100 text-base font-semibold text-brand-700 ring-1 ring-inset ring-brand-200">
                            {{ mb_strtoupper(mb_substr($host->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $host->name }}</p>
                            <p class="mt-1 text-sm text-ink-muted">{{ collect([$property->hostProfile->city, $property->hostProfile->country])->filter()->join(', ') ?: $property->city }}</p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <x-badge variant="success">{{ __('Verified host') }}</x-badge>
                    </div>

                    <p class="mt-4 text-sm leading-6 text-ink-muted">{{ $property->hostProfile->bio ?: __('This host has not added an introduction yet.') }}</p>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
