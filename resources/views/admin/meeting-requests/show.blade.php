<x-layouts.admin :title="__('Meeting request')" :heading="__('Schedule appointments')">
    <a href="{{ route('admin.meeting-requests.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
        <span aria-hidden="true">←</span>
        {{ __('Back to meeting requests') }}
    </a>

    <x-card tone="violet" :title="__('Request summary')" :description="__('Notify one or more shortlisted candidates to invite them to an appointment with the employer.')">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-violet-700">{{ __('Employer') }}</p>
                <p class="mt-1 text-sm font-medium text-ink">{{ $meetingRequest->company?->name ?? __('Company removed') }}</p>
                @if ($meetingRequest->company?->user)
                    <p class="mt-1 text-xs text-ink-muted">{{ $meetingRequest->company->user->email }}</p>
                @endif
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-violet-700">{{ __('Vacancy') }}</p>
                <p class="mt-1 text-sm font-medium text-ink">{{ $meetingRequest->vacancy?->title ?? __('Vacancy removed') }}</p>
                @if ($meetingRequest->vacancy)
                    <p class="mt-1 text-xs text-ink-muted">{{ collect([$meetingRequest->vacancy->city, $meetingRequest->vacancy->country])->filter()->join(', ') }}</p>
                @endif
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-violet-700">{{ __('Requested') }}</p>
                <p class="mt-1 text-sm font-medium text-ink">{{ $meetingRequest->created_at->format('j M Y') }}</p>
                <p class="mt-1 text-xs text-ink-muted">{{ $meetingRequest->created_at->diffForHumans() }}</p>
            </div>

            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-violet-700">{{ __('Status') }}</p>
                <p class="mt-1">
                    <x-badge :variant="$meetingRequest->status->badgeVariant()">{{ $meetingRequest->status->label() }}</x-badge>
                </p>
                @if ($meetingRequest->scheduled_at)
                    <p class="mt-1 text-xs text-ink-muted">{{ __('Scheduled :date', ['date' => $meetingRequest->scheduled_at->format('j M Y')]) }}</p>
                @endif
            </div>
        </div>
    </x-card>

    <x-card :title="__('Shortlisted candidates')" :description="__('Candidates the employer shortlisted for this vacancy. Notify a candidate to send them an appointment request.')">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.meeting-requests.show', $meetingRequest) }}" @class([
                'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                'bg-brand-600 text-white shadow-button' => $filter === 'all',
                'border border-line bg-panel text-ink-muted hover:bg-panel-strong hover:text-ink' => $filter !== 'all',
            ])>
                {{ __('All') }}
                <span class="rounded-full px-2 py-0.5 text-xs {{ $filter === 'all' ? 'bg-white/15 text-white' : 'bg-panel-strong text-ink-muted' }}">{{ number_format($pendingCount + $notifiedCount) }}</span>
            </a>

            <a href="{{ route('admin.meeting-requests.show', [$meetingRequest, 'filter' => 'pending']) }}" @class([
                'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                'bg-amber-600 text-white shadow-button' => $filter === 'pending',
                'border border-line bg-panel text-ink-muted hover:bg-panel-strong hover:text-ink' => $filter !== 'pending',
            ])>
                {{ __('Still pending') }}
                <span class="rounded-full px-2 py-0.5 text-xs {{ $filter === 'pending' ? 'bg-white/15 text-white' : 'bg-panel-strong text-ink-muted' }}">{{ number_format($pendingCount) }}</span>
            </a>

            <a href="{{ route('admin.meeting-requests.show', [$meetingRequest, 'filter' => 'notified']) }}" @class([
                'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition',
                'bg-emerald-600 text-white shadow-button' => $filter === 'notified',
                'border border-line bg-panel text-ink-muted hover:bg-panel-strong hover:text-ink' => $filter !== 'notified',
            ])>
                {{ __('Notified') }}
                <span class="rounded-full px-2 py-0.5 text-xs {{ $filter === 'notified' ? 'bg-white/15 text-white' : 'bg-panel-strong text-ink-muted' }}">{{ number_format($notifiedCount) }}</span>
            </a>
        </div>

        @if ($meetingRequest->isDeclined())
            <div class="mb-4">
                <x-alert type="warning">{{ __('This meeting request was declined. Reopen it from the meeting requests list before notifying candidates.') }}</x-alert>
            </div>
        @endif

        @if ($shortlisted->isEmpty())
            @if ($filter === 'pending')
                <x-empty-state :title="__('No candidates still pending')" :description="__('Every shortlisted candidate has already been notified.')" />
            @elseif ($filter === 'notified')
                <x-empty-state :title="__('No candidates notified yet')" :description="__('Use the Notify button on a candidate to send them an appointment request.')" />
            @else
                <x-empty-state :title="__('No shortlisted candidates')" :description="__('The employer has not shortlisted any candidate for this vacancy yet.')" />
            @endif
        @else
            <x-table :headers="[__('Candidate'), __('Match'), __('Location'), __('Contact'), __('Status'), __('Actions')]">
                @foreach ($shortlisted as $match)
                    @php
                        $profile = $match->studentProfile;
                        $isNotified = $profile && in_array($profile->user_id, $notifiedUserIds, true);
                        $isRejected = $profile && in_array($profile->user_id, $rejectedUserIds, true);
                    @endphp

                    <tr>
                        <td class="px-4 py-4">
                            <div class="min-w-44">
                                <p class="font-semibold text-ink">{{ $profile?->user?->name ?? __('Candidate removed') }}</p>
                                @if ($profile?->headline)
                                    <p class="mt-1 text-xs text-ink-muted">{{ $profile->headline }}</p>
                                @endif
                            </div>
                        </td>

                        <td class="px-4 py-4">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-ink">{{ $match->score }}%</span>
                                <x-badge :variant="$match->bandVariant()">{{ $match->bandLabel() }}</x-badge>
                            </div>
                        </td>

                        <td class="px-4 py-4 text-ink-muted">
                            {{ collect([$profile?->city, $profile?->country])->filter()->join(', ') ?: __('Not provided') }}
                        </td>

                        <td class="px-4 py-4">
                            <div class="space-y-1 text-sm">
                                <p class="text-ink">{{ $profile?->user?->email ?? __('Not provided') }}</p>
                                @if ($profile?->phone)
                                    <p class="text-xs text-ink-muted">{{ $profile->phone }}</p>
                                @endif
                            </div>
                        </td>

                        <td class="px-4 py-4">
                            @if ($profile && in_array($profile->user_id, $paidUserIds, true))
                                <x-badge variant="success">{{ __('Booked') }}</x-badge>
                            @elseif ($isRejected)
                                <x-badge variant="danger">{{ __('Rejected') }}</x-badge>
                            @elseif ($isNotified)
                                <x-badge variant="success">{{ __('Notified') }}</x-badge>
                            @else
                                <x-badge variant="warning">{{ __('Pending') }}</x-badge>
                            @endif
                        </td>

                        <td class="px-4 py-4">
                            @if ($profile && in_array($profile->user_id, $paidUserIds, true))
                                <div class="flex min-w-32 flex-col gap-2">
                                    <x-button type="button" variant="secondary" disabled>{{ __('Booked') }}</x-button>
                                    @php $paidPayment = $paidPayments->get($profile->user_id); @endphp
                                    @if ($paidPayment && $paidPayment->interview_status !== 'hired')
                                        <form
                                            method="POST"
                                            action="{{ route('admin.billing.appointments.refund', $paidPayment) }}"
                                            onsubmit="return confirm(@js(__('Refund :amount to :name? Use this when the candidate attended but was not selected.', ['amount' => $paidPayment->refundableLabel(), 'name' => $paidPayment->user?->name ?? __('the jobseeker')])) )"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <x-button type="submit" variant="danger" class="w-full">{{ __('Refund') }}</x-button>
                                        </form>
                                    @endif
                                </div>
                            @elseif ($isRejected)
                                <x-button type="button" variant="secondary" disabled>{{ __('Rejected') }}</x-button>
                            @elseif ($isNotified)
                                <x-button type="button" variant="secondary" disabled>{{ __('Notified') }}</x-button>
                            @elseif ($profile && $meetingRequest->isDeclined())
                                <x-button type="button" variant="violet" disabled>{{ __('Notify') }}</x-button>
                            @elseif ($profile)
                                <form method="POST" action="{{ route('admin.meeting-requests.notify', $meetingRequest) }}">
                                    @csrf
                                    <input type="hidden" name="student_profile_id" value="{{ $profile->id }}">
                                    <x-button type="submit" variant="violet">
                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                            <path d="M10 3.5a4 4 0 0 0-4 4v2.2c0 .7-.3 1.4-.8 1.9l-.7.8h11l-.7-.8a2.8 2.8 0 0 1-.8-1.9V7.5a4 4 0 0 0-4-4ZM8.5 15a1.5 1.5 0 0 0 3 0" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        {{ __('Notify') }}
                                    </x-button>
                                </form>
                            @else
                                <span class="text-xs text-ink-muted">{{ __('Unavailable') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </x-card>
</x-layouts.admin>
