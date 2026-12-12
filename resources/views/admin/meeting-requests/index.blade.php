<x-layouts.admin :title="__('Meeting requests')" :heading="__('Candidate meeting requests')">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card :href="route('admin.meeting-requests.index', ['status' => 'all'])" :label="__('All requests')" :value="number_format($counts['all'])" :description="__('Every meeting request from employers')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="amber" :href="route('admin.meeting-requests.index', ['status' => 'pending'])" :label="__('Pending')" :value="number_format($counts['pending'])" :description="__('Waiting for an admin to arrange a meeting')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M10 4.5V10l3.5 2M10 2.5a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="emerald" :href="route('admin.meeting-requests.index', ['status' => 'scheduled'])" :label="__('Scheduled')" :value="number_format($counts['scheduled'])" :description="__('Meetings arranged by an admin')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="m6 10 2.5 2.5L14 7M10 2.5a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="sky" :href="route('admin.meeting-requests.index', ['status' => 'declined'])" :label="__('Declined')" :value="number_format($counts['declined'])" :description="__('Requests that were declined')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="m7 7 6 6M13 7l-6 6M10 2.5a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ([
            'all' => __('All'),
            'pending' => __('Pending'),
            'scheduled' => __('Scheduled'),
            'declined' => __('Declined'),
        ] as $value => $label)
            <a
                href="{{ route('admin.meeting-requests.index', ['status' => $value]) }}"
                @class([
                    'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                    'bg-brand-600 text-white shadow-button' => $status === $value,
                    'border border-line bg-panel text-ink-muted hover:bg-panel-strong hover:text-ink' => $status !== $value,
                ])
            >
                {{ $label }}
                <span @class([
                    'rounded-full px-2 py-0.5 text-xs',
                    'bg-white/15 text-white' => $status === $value,
                    'bg-panel-strong text-ink-muted' => $status !== $value,
                ])>{{ number_format($counts[$value]) }}</span>
            </a>
        @endforeach
    </div>

    <x-card :title="__('Meeting requests')" :description="__('Employers ask admins to arrange a meeting with the shortlisted candidates for a vacancy.')">
        @if ($meetingRequests->isEmpty())
            <x-empty-state :title="__('No meeting requests yet')" :description="__('Requests appear here when an employer asks to schedule a meeting with their shortlisted candidates.')">
                <x-slot:action>
                    <x-button :href="route('admin.meeting-requests.index')" variant="secondary">{{ __('Clear filters') }}</x-button>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="space-y-4">
                @foreach ($meetingRequests as $meetingRequest)
                    @php
                        $shortlisted = $meetingRequest->vacancy?->jobMatches ?? collect();
                    @endphp

                    <article @class([
                        'rounded-2xl border p-4 shadow-sm transition hover:border-brand-200 sm:p-5',
                        'border-amber-200 bg-amber-50/60' => $meetingRequest->status === \App\Enums\MeetingRequestStatus::Pending,
                        'border-emerald-200 bg-emerald-50/60' => $meetingRequest->status === \App\Enums\MeetingRequestStatus::Scheduled,
                        'border-line bg-panel-strong/40' => $meetingRequest->status === \App\Enums\MeetingRequestStatus::Declined,
                    ])>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 ring-1 ring-inset ring-violet-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                </span>

                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $meetingRequest->vacancy?->title ?? __('Vacancy removed') }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-muted">
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="7.5" width="18" height="12" rx="2" /><path stroke-linecap="round" stroke-linejoin="round" d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3 13h18" /></svg>
                                            {{ $meetingRequest->company?->name ?? __('Company removed') }}
                                        </span>

                                        @if ($meetingRequest->vacancy)
                                            <span class="inline-flex items-center gap-1">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                                {{ collect([$meetingRequest->vacancy->city, $meetingRequest->vacancy->country])->filter()->join(', ') }}
                                            </span>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="shrink-0 sm:text-right">
                                <x-badge :variant="$meetingRequest->status->badgeVariant()">{{ $meetingRequest->status->label() }}</x-badge>

                                @if ($meetingRequest->scheduled_at)
                                    <p class="mt-1.5 text-xs text-ink-muted">{{ __('Scheduled :date', ['date' => $meetingRequest->scheduled_at->format('j M Y')]) }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4">
                            @if ($shortlisted->isNotEmpty())
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge variant="violet">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="3.5" /><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 20c.8-3.2 2.9-5 5.5-5s4.7 1.8 5.5 5M16.5 5.2a3.5 3.5 0 0 1 0 5.9M17.8 15.3c1.9.5 3.1 2 3.7 4.7" /></svg>
                                        {{ trans_choice(':count candidate|:count candidates', $shortlisted->count()) }}
                                    </x-badge>

                                    @foreach ($shortlisted->take(5) as $match)
                                        @php
                                            $candidateName = $match->studentProfile?->user?->name ?? __('Candidate removed');
                                            $candidateInitials = collect(explode(' ', trim($candidateName)))
                                                ->filter()
                                                ->take(2)
                                                ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
                                                ->join('');
                                        @endphp

                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-panel px-2.5 py-1 text-xs font-medium text-ink">
                                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-violet-100 text-[9px] font-bold text-violet-700" aria-hidden="true">{{ $candidateInitials ?: '?' }}</span>
                                            {{ $candidateName }}
                                        </span>
                                    @endforeach

                                    @if ($shortlisted->count() > 5)
                                        <span class="text-xs text-ink-muted">{{ __('+:count more', ['count' => $shortlisted->count() - 5]) }}</span>
                                    @endif
                                </div>
                            @else
                                <p class="text-xs text-ink-muted">{{ __('No shortlisted candidates.') }}</p>
                            @endif
                        </div>

                        <div class="mt-4 flex flex-col gap-3 border-t border-line pt-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-muted">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                    {{ $meetingRequest->created_at->format('j M Y') }} · {{ $meetingRequest->created_at->diffForHumans() }}
                                </span>

                                @if ($meetingRequest->company?->user)
                                    <span class="inline-flex min-w-0 items-center gap-1.5">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><path stroke-linecap="round" stroke-linejoin="round" d="m3.5 7 8.5 6 8.5-6" /></svg>
                                        <span class="truncate">{{ $meetingRequest->company->user->email }}</span>
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($meetingRequest->isPending())
                                    <a href="{{ route('admin.meeting-requests.show', $meetingRequest) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-panel text-ink-muted transition hover:bg-panel-strong hover:text-ink" title="{{ __('Mark scheduled') }}" aria-label="{{ __('Mark scheduled') }}">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </a>

                                    <form method="POST" action="{{ route('admin.meeting-requests.decline', $meetingRequest) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-700 transition hover:bg-rose-100" title="{{ __('Decline') }}" aria-label="{{ __('Decline') }}">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                <path d="m6 6 8 8M14 6l-8 8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    </form>
                                @elseif ($meetingRequest->isScheduled())
                                    <a href="{{ route('admin.meeting-requests.show', $meetingRequest) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-orange-200 bg-orange-50 text-orange-700 transition hover:bg-orange-100" title="{{ __('View candidates') }}" aria-label="{{ __('View candidates') }}">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M3.5 10s1.7-4.5 6.5-4.5S16.5 10 16.5 10 14.8 14.5 10 14.5 3.5 10 3.5 10ZM10 7.8a2.2 2.2 0 1 0 0 4.4 2.2 2.2 0 0 0 0-4.4Z" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </a>

                                    <form method="POST" action="{{ route('admin.meeting-requests.decline', $meetingRequest) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-700 transition hover:bg-rose-100" title="{{ __('Cancel meeting') }}" aria-label="{{ __('Cancel meeting') }}">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                <path d="m6 6 8 8M14 6l-8 8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.meeting-requests.show', $meetingRequest) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-orange-200 bg-orange-50 text-orange-700 transition hover:bg-orange-100" title="{{ __('View candidates') }}" aria-label="{{ __('View candidates') }}">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M3.5 10s1.7-4.5 6.5-4.5S16.5 10 16.5 10 14.8 14.5 10 14.5 3.5 10 3.5 10ZM10 7.8a2.2 2.2 0 1 0 0 4.4 2.2 2.2 0 0 0 0-4.4Z" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </a>

                                    <form method="POST" action="{{ route('admin.meeting-requests.reopen', $meetingRequest) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-panel text-ink-muted transition hover:bg-panel-strong hover:text-ink" title="{{ __('Reopen') }}" aria-label="{{ __('Reopen') }}">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                                <path d="M4 10a6 6 0 1 0 1.76-4.24M4 4v4h4" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-4">
                <x-pagination :paginator="$meetingRequests" />
            </div>
        @endif
    </x-card>
</x-layouts.admin>
