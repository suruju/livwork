<x-layouts.app :title="__('Pending appointments')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="violet">{{ __('Student') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Pending appointments') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('When an employer shortlists you and asks the admin to arrange a meeting, the appointment request appears here. Schedule it, or reject it if the role is no longer right for you.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('student.dashboard')" variant="secondary">{{ __('Dashboard') }}</x-button>
                <x-button :href="route('student.matches.index')" variant="secondary">{{ __('My matches') }}</x-button>
            </div>
        </header>

        <div class="mt-8 space-y-6">
            @if (($reminders ?? collect())->isNotEmpty())
                <div class="space-y-3">
                    <h2 class="text-base font-semibold text-ink">{{ __('Appointment reminders') }}</h2>

                    @foreach ($reminders as $reminder)
                        <div class="flex flex-col gap-2 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-violet-900">{{ $reminder->data['message'] ?? __('You have an upcoming appointment.') }}</p>
                            <x-badge variant="violet">{{ __('Reminder') }}</x-badge>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($appointments->isEmpty())
                <x-empty-state :title="__('No appointment requests yet')" :description="__('You will be notified here when an employer asks to meet you about a role you were shortlisted for.')">
                    <x-slot:action>
                        <x-button :href="route('jobs.index')">{{ __('Browse jobs') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="warning">{{ trans_choice(':count pending appointment|:count pending appointments', $pendingCount) }}</x-badge>
                    <span class="text-sm text-ink-muted">{{ __('New requests are Pending until you schedule and pay the appointment deposit — or reject the request if you no longer want the meeting.') }}</span>
                </div>

                <x-table :headers="[__('Appointment'), __('Employer'), __('Received'), __('Status'), __('Actions')]">
                    @foreach ($appointments as $appointment)
                        @php
                            $notification = $appointment['notification'];
                            $meetingRequest = $appointment['meetingRequest'];
                            $vacancy = $meetingRequest?->vacancy;
                            $company = $meetingRequest?->company;
                            $rejectedAt = $appointment['rejectedAt'] ?? null;
                            $isRejected = $rejectedAt !== null;
                            $isPaid = $appointment['booking']?->isPaid() ?? false;
                        @endphp

                        <tr x-data="{ rejectOpen: false }" @class([
                            'bg-rose-50/60' => $isRejected,
                        ])>
                            <td class="px-4 py-4">
                                <div class="min-w-56">
                                    <p class="font-semibold text-ink">{{ $vacancy?->title ?? __('Vacancy removed') }}</p>
                                    <p class="mt-1 text-xs leading-5 text-ink-muted">{{ $notification->data['message'] ?? __('You have an appointment request.') }}</p>
                                </div>
                            </td>

                            <td class="px-4 py-4">
                                <div class="min-w-40">
                                    <p class="font-medium text-ink">{{ $company?->name ?? __('Employer removed') }}</p>
                                    @if ($vacancy)
                                        <p class="mt-1 text-xs text-ink-muted">{{ collect([$vacancy->city, $vacancy->country])->filter()->join(', ') }}</p>
                                    @endif
                                </div>
                            </td>

                            <td class="px-4 py-4 text-ink-muted">
                                <p>{{ $notification->created_at->format('j M Y') }}</p>
                                <p class="mt-1 text-xs">{{ $notification->created_at->diffForHumans() }}</p>
                            </td>

                            <td class="px-4 py-4">
                                @if ($isRejected)
                                    <x-badge variant="danger">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <circle cx="10" cy="10" r="7.5" />
                                            <path d="m7.5 7.5 5 5m0-5-5 5" stroke-linecap="round" />
                                        </svg>
                                        {{ __('Rejected') }}
                                    </x-badge>
                                    <p class="mt-1 text-xs text-ink-muted">{{ __('Rejected :date', ['date' => $rejectedAt->format('j M Y')]) }}</p>
                                    @if (filled($appointment['rejectionReason'] ?? null))
                                        <p class="mt-1 line-clamp-2 max-w-56 text-xs text-ink-muted italic">“{{ $appointment['rejectionReason'] }}”</p>
                                    @endif
                                @elseif ($isPaid)
                                    <x-badge variant="success">{{ __('Scheduled') }}</x-badge>
                                    @if ($appointment['booking']->scheduled_for)
                                        <p class="mt-1 text-xs text-ink-muted">{{ $appointment['booking']->scheduled_for->format('j M Y, H:i') }}</p>
                                    @endif
                                @elseif ($notification->read_at)
                                    <x-badge variant="neutral">{{ __('Seen') }}</x-badge>
                                @else
                                    <x-badge variant="warning">{{ __('Pending') }}</x-badge>
                                @endif
                            </td>

                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-2">
                                    @if ($vacancy)
                                        <x-button :href="route('jobs.show', $vacancy)" variant="secondary">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path d="M2.5 10S5 4.5 10 4.5 17.5 10 17.5 10 15 15.5 10 15.5 2.5 10 2.5 10Z" />
                                                <circle cx="10" cy="10" r="2.5" />
                                            </svg>
                                            {{ __('View vacancy') }}
                                        </x-button>
                                    @endif

                                    @if ($appointment['booking']?->isScheduled())
                                        <x-button :href="route('student.appointments.chat', $appointment['booking'])" variant="secondary">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m8-2a9 9 0 10-4.2 7.6L21 21l-1.1-3.8A8.96 8.96 0 0021 12z" />
                                            </svg>
                                            {{ __('Chat') }}
                                        </x-button>
                                    @endif

                                    @if ($isRejected)
                                        <x-button type="button" variant="secondary" disabled>
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <circle cx="10" cy="10" r="7.5" />
                                                <path d="m7.5 7.5 5 5m0-5-5 5" stroke-linecap="round" />
                                            </svg>
                                            {{ __('Rejected') }}
                                        </x-button>
                                    @elseif ($isPaid)
                                        <x-button type="button" variant="secondary" disabled>
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                                                <path d="m6.8 11.8 2.1 2.1 4-4.2" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                            {{ __('Scheduled') }}
                                        </x-button>
                                    @else
                                        <x-button :href="route('student.appointments.schedule', $notification->id)" variant="violet">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                                                <path d="m6.8 11.8 2.1 2.1 4-4.2" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                            {{ __('Schedule') }}
                                        </x-button>

                                        <x-button
                                            type="button"
                                            variant="secondary"
                                            class="border-rose-200 text-rose-600 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700"
                                            x-on:click="rejectOpen = !rejectOpen"
                                            x-bind:aria-expanded="rejectOpen.toString()"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <circle cx="10" cy="10" r="7.5" />
                                                <path d="m7.5 7.5 5 5m0-5-5 5" stroke-linecap="round" />
                                            </svg>
                                            {{ __('Reject') }}
                                        </x-button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        @if (! $isPaid && ! $isRejected)
                            <tr x-show="rejectOpen" x-cloak x-transition>
                                <td colspan="5" class="bg-rose-50/70 px-4 py-4">
                                    <form method="POST" action="{{ route('student.appointments.reject', $notification->id) }}" class="max-w-xl space-y-4">
                                        @csrf
                                        @method('PATCH')

                                        <div class="flex items-start gap-3">
                                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-rose-100 text-rose-600 ring-1 ring-rose-200 ring-inset" aria-hidden="true">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <circle cx="10" cy="10" r="7.5" />
                                                    <path d="m7.5 7.5 5 5m0-5-5 5" stroke-linecap="round" />
                                                </svg>
                                            </span>
                                            <div>
                                                <p class="text-sm font-semibold text-ink">{{ __('Reject this appointment?') }}</p>
                                                <p class="mt-0.5 text-xs leading-5 text-ink-muted">{{ __('This cannot be undone. The employer and the admin will be notified that you rejected this meeting.') }}</p>
                                            </div>
                                        </div>

                                        <x-textarea
                                            name="reason"
                                            :label="__('Reason (optional)')"
                                            :hint="__('Helps the employer and admin understand, and is shared with them.')"
                                            :rows="2"
                                            maxlength="500"
                                            :placeholder="__('e.g. The role or schedule no longer works for me')"
                                        />

                                        <div class="flex flex-wrap gap-2">
                                            <x-button type="submit" variant="danger">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <circle cx="10" cy="10" r="7.5" />
                                                    <path d="m7.5 7.5 5 5m0-5-5 5" stroke-linecap="round" />
                                                </svg>
                                                {{ __('Confirm rejection') }}
                                            </x-button>
                                            <x-button type="button" variant="secondary" x-on:click="rejectOpen = false">{{ __('Keep appointment') }}</x-button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$paginator" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
