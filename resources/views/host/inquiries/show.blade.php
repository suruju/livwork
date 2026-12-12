@php
    $profile = $inquiry->studentProfile;
    $student = $profile->user;
    $property = $inquiry->property;
    $cover = $property->images->first();
    $currency = config('livwork.currencies.'.$profile->currency, $profile->currency);
    $budgetLabel = null;

    if ($profile->budget_min !== null && $profile->budget_max !== null) {
        $budgetLabel = $currency.number_format($profile->budget_min).' – '.$currency.number_format($profile->budget_max);
    } elseif ($profile->budget_min !== null) {
        $budgetLabel = __('From :amount', ['amount' => $currency.number_format($profile->budget_min)]);
    } elseif ($profile->budget_max !== null) {
        $budgetLabel = __('Up to :amount', ['amount' => $currency.number_format($profile->budget_max)]);
    }

    $selectedStatus = old('status', in_array($inquiry->status->value, array_keys($statuses), true)
        ? $inquiry->status->value
        : \App\Enums\HousingInquiryStatus::Reviewing->value);
@endphp

<x-layouts.app :title="__('Inquiry: :name', ['name' => $student->name])">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('host.inquiries.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">&larr;</span>
            {{ __('Back to housing inquiries') }}
        </a>

        <header class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 gap-4">
                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-700 ring-1 ring-inset ring-brand-200">
                    {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}
                </span>

                <div class="min-w-0">
                    <x-badge variant="brand">{{ __('Student inquiry') }}</x-badge>
                    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $student->name }}</h1>
                    <p class="mt-2 text-sm text-ink-muted">{{ $profile->headline ?: __('Student') }}</p>
                    <p class="mt-1 text-xs text-ink-muted">{{ __('Asked about :property on :date', ['property' => $property->title, 'date' => $inquiry->created_at->format('j M Y')]) }}</p>
                </div>
            </div>

            <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
        </header>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <x-card :title="__('Inquiry message')">
                    <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $inquiry->message }}</div>

                    <dl class="mt-6 grid gap-4 border-t border-line/80 pt-5 text-sm sm:grid-cols-3">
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
                    </dl>
                </x-card>

                <x-card :title="__('Student profile')">
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-ink-muted">{{ __('Email') }}</dt>
                            <dd class="mt-1 font-medium text-ink">
                                <a href="mailto:{{ $student->email }}" class="underline decoration-line underline-offset-4 transition hover:text-brand-700">{{ $student->email }}</a>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Phone') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $profile->phone ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Location') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ collect([$profile->city, $profile->country])->filter()->join(', ') ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Nationality') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $profile->nationality ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Study level') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $profile->study_level?->label() ?? __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Institution') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $profile->institution ?: __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Arrival') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $profile->arrival_date?->format('F Y') ?? __('Not provided') }}</dd>
                        </div>

                        <div>
                            <dt class="text-ink-muted">{{ __('Housing budget') }}</dt>
                            <dd class="mt-1 font-medium text-ink">{{ $budgetLabel ?? __('Not provided') }}</dd>
                        </div>
                    </dl>

                    @if ($profile->summary)
                        <div class="mt-5 whitespace-pre-line border-t border-line/80 pt-5 text-sm leading-7 text-ink-muted">{{ $profile->summary }}</div>
                    @endif
                </x-card>

                <x-card :title="__('Your response')" :description="__('The student sees this response on their inquiry.')">
                    @if ($inquiry->host_response)
                        <div class="whitespace-pre-line text-sm leading-7 text-ink-muted">{{ $inquiry->host_response }}</div>
                    @else
                        <p class="text-sm leading-6 text-ink-muted">{{ __('You have not written a response yet.') }}</p>
                    @endif
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Review inquiry')" :description="__('Update the status and reply to the student.')">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-panel-strong/40 px-4 py-3">
                        <span class="text-sm text-ink-muted">{{ __('Current status') }}</span>
                        <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
                    </div>

                    @if ($inquiry->status === \App\Enums\HousingInquiryStatus::Withdrawn)
                        <div class="mt-4">
                            <x-alert type="warning">
                                {{ __('The student withdrew this inquiry, so its status can no longer be changed.') }}
                            </x-alert>
                        </div>
                    @else
                        <form method="POST" action="{{ route('host.inquiries.status', $inquiry) }}" class="mt-4 space-y-4">
                            @csrf
                            @method('PATCH')

                            <x-select name="status" :label="__('Set status')" hint="{{ __('Move the inquiry to the stage that fits your review.') }}">
                                @foreach ($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                                @endforeach
                            </x-select>

                            <x-textarea name="host_response" :label="__('Reply to the student')" :value="$inquiry->host_response" :rows="6" :hint="__('Share next steps, ask a question, or explain your decision.')" />

                            <x-button type="submit" class="w-full">{{ __('Update inquiry') }}</x-button>
                        </form>
                    @endif
                </x-card>

                <x-card :title="__('Home')">
                    <div class="flex items-center gap-3">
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
                        </div>
                    </div>

                    <dl class="mt-4 space-y-3 border-t border-line/80 pt-4 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Rent') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->rentLabel() }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Available from') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->available_from->format('j M Y') }}</dd>
                        </div>

                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-ink-muted">{{ __('Maximum guests') }}</dt>
                            <dd class="text-right font-medium text-ink">{{ $property->max_guests }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 space-y-2">
                        @if ($property->isListed())
                            <x-button :href="route('housing.show', $property)" variant="secondary" class="w-full">{{ __('View public listing') }}</x-button>
                        @endif

                        <x-button :href="route('host.properties.edit', $property)" variant="secondary" class="w-full">{{ __('Edit listing') }}</x-button>
                    </div>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
