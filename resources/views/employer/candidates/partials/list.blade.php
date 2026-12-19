@php
    $previewProfileIds = $previewProfileIds ?? [];
    $shortlistedProfileIds = $shortlistedProfileIds ?? [];
    $applicationIdByProfile = $applicationIdByProfile ?? [];
    $scheduledPayments = $scheduledPayments ?? collect();
    $tab = $tab ?? 'all';
    $isScheduledTab = $tab === 'scheduled';
@endphp

<x-card
    :title="match ($tab) { 'shortlisted' => __('Shortlisted candidates'), 'scheduled' => __('Scheduled candidates'), default => __('Qualified candidate list') }"
    :description="match ($tab) {
        'shortlisted' => __('Candidates you have shortlisted for this vacancy. Remove any you no longer want to meet.'),
        'scheduled' => __('Candidates who paid the appointment deposit and scheduled a meeting for this vacancy. If you are unavailable at their chosen time, use Reschedule to move it later.'),
        default => ($isUnlocked
            ? __('All profiles scoring :threshold or higher for this vacancy.', ['threshold' => $threshold])
            : ($freePreviewLimit > 0
                ? trans_choice('The admin allows :count qualified candidate to be viewed for free. Other profiles stay locked until you unlock this vacancy.|The admin allows :count qualified candidates to be viewed for free. Other profiles stay locked until you unlock this vacancy.', $freePreviewLimit)
                : __('All qualified profiles stay locked until you unlock this vacancy.'))),
    }"
>
    @if ($isScheduledTab)
        @if ($candidateMatches->isEmpty())
            <x-empty-state :title="__('No scheduled candidates yet')" :description="__('Candidates appear here once they have paid the appointment deposit and scheduled a meeting.')">
                <x-slot:action>
                    <x-button :href="route('employer.vacancies.candidates.index', ['vacancy' => $vacancy, 'tab' => 'shortlisted'])" variant="secondary">{{ __('View shortlisted candidates') }}</x-button>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="space-y-4">
                @foreach ($candidateMatches as $match)
                    @php
                        $profile = $match->studentProfile;
                        $isShortlisted = in_array($profile->id, $shortlistedProfileIds, true);
                        $scheduledPayment = $scheduledPayments->get($profile->id);
                        $initials = collect(explode(' ', trim($profile->user->name)))
                            ->filter()
                            ->take(2)
                            ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
                            ->join('');
                        $location = collect([$profile->city, $profile->country])->filter()->join(', ');
                        $applicationId = $applicationIdByProfile[$profile->id] ?? null;
                        $profileUrl = $match->score >= $threshold || ! $applicationId
                            ? route('employer.vacancies.candidates.show', [$vacancy, $profile])
                            : route('employer.applications.show', $applicationId);
                    @endphp

                    <article
                        x-data="{ rescheduling: false }"
                        class="rounded-2xl border border-line bg-panel p-4 shadow-sm transition hover:border-brand-200 sm:p-5"
                    >
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 ring-1 ring-inset ring-brand-200" aria-hidden="true">
                                    {{ $initials ?: '?' }}
                                </span>

                                <div class="min-w-0">
                                    <a href="{{ $profileUrl }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $profile->user->name }}</a>
                                    <p class="mt-0.5 truncate text-sm text-ink-muted">{{ $profile->headline ?: __('Student candidate') }}</p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                            {{ $location ?: __('Location not provided') }}
                                        </span>

                                        @if ($isShortlisted)
                                            <span class="inline-flex items-center gap-1 font-medium text-amber-700">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 3.75A1.75 1.75 0 0 1 6.75 2h6.5A1.75 1.75 0 0 1 15 3.75v13.5a.75.75 0 0 1-1.14.64L10 15.5l-3.86 2.39A.75.75 0 0 1 5 17.25V3.75Z" /></svg>
                                                {{ __('Shortlisted') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 sm:shrink-0">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-200" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                </span>

                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold tracking-wide text-ink-muted uppercase">{{ __('Scheduled') }}</p>
                                    <p class="text-sm font-semibold text-ink">{{ $scheduledPayment?->scheduled_for?->format('j M Y, H:i') ?? __('To be confirmed') }}</p>
                                    @if ($scheduledPayment?->paid_at)
                                        <p class="mt-0.5 inline-flex items-center gap-1 text-xs text-ink-muted">
                                            <svg class="h-3.5 w-3.5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                            {{ __('Deposit paid') }} · {{ $scheduledPayment->paid_at->format('j M Y') }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="w-full sm:w-44 sm:shrink-0">
                                <label for="interview-status-{{ $profile->id }}" class="mb-1 block text-[11px] font-semibold tracking-wide text-ink-muted uppercase">{{ __('Interview status') }}</label>
                                <form method="POST" action="{{ route('employer.vacancies.candidates.scheduled-status', [$vacancy, $profile]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select id="interview-status-{{ $profile->id }}" name="interview_status" onchange="this.form.submit()" class="w-full rounded-lg border border-line bg-panel px-3 py-2 text-sm text-ink shadow-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                                        <option value="pending" @selected(($scheduledPayment?->interview_status ?? 'pending') === 'pending')>{{ __('Pending') }}</option>
                                        <option value="hired" @selected($scheduledPayment?->interview_status === 'hired')>{{ __('Hired') }}</option>
                                        <option value="denied" @selected($scheduledPayment?->interview_status === 'denied')>{{ __('Denied') }}</option>
                                    </select>
                                </form>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($scheduledPayment?->isScheduled())
                                    <x-button :href="route('employer.appointments.chat', $scheduledPayment)" variant="secondary">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m8-2a9 9 0 10-4.2 7.6L21 21l-1.1-3.8A8.96 8.96 0 0021 12z" /></svg>
                                        {{ __('Chat') }}
                                    </x-button>
                                @endif

                                <x-button :href="$profileUrl" variant="ghost">
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                    {{ __('View profile') }}
                                </x-button>

                                @if ($scheduledPayment?->canBeRescheduled())
                                    <x-button type="button" variant="secondary" x-on:click="rescheduling = ! rescheduling" x-bind:aria-expanded="rescheduling">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                                        {{ __('Reschedule') }}
                                    </x-button>
                                @endif
                            </div>
                        </div>

                        @if ($scheduledPayment?->canBeRescheduled())
                            <div x-show="rescheduling" x-cloak class="mt-4 border-t border-dashed border-line pt-4">
                                <p class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink">
                                    <svg class="h-4 w-4 shrink-0 text-violet-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                    {{ __('Move this appointment') }}
                                </p>
                                <p class="mt-1 text-xs text-ink-muted">{{ __('Pick a later date and time. The job seeker and the admin will be notified of the change.') }}</p>

                                <form method="POST" action="{{ route('employer.vacancies.candidates.reschedule', [$vacancy, $profile]) }}" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-end">
                                    @csrf
                                    @method('PATCH')

                                    <div class="flex-1">
                                        <label for="reschedule-{{ $profile->id }}" class="mb-1 block text-xs font-medium text-ink-muted">{{ __('New date and time') }}</label>
                                        <input
                                            id="reschedule-{{ $profile->id }}"
                                            type="datetime-local"
                                            name="scheduled_for"
                                            required
                                            step="60"
                                            @if ($scheduledPayment->scheduled_for) min="{{ $scheduledPayment->scheduled_for->copy()->addMinute()->format('Y-m-d\TH:i') }}" @endif
                                            class="w-full rounded-lg border border-line bg-panel px-3 py-2 text-sm text-ink shadow-sm focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                                        >
                                        @if ($scheduledPayment->scheduled_for)
                                            <p class="mt-1 text-xs text-ink-muted">{{ __('Must be after :current', ['current' => $scheduledPayment->scheduled_for->format('j M Y, H:i')]) }}</p>
                                        @endif
                                    </div>

                                    <div class="flex gap-2">
                                        <x-button type="button" variant="secondary" x-on:click="rescheduling = false">{{ __('Cancel') }}</x-button>
                                        <x-button type="submit" variant="violet">{{ __('Update schedule') }}</x-button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="mt-4">
                <x-pagination :paginator="$candidateMatches" />
            </div>
        @endif
    @elseif ($candidateMatches->isEmpty())
        <x-empty-state :title="__('No qualified candidates available')" :description="__('Candidate matches can change when student profiles change. Refresh candidates to check again.')" />
    @else
        <div class="space-y-4">
            @foreach ($candidateMatches as $match)
                @php
                    $profile = $match->studentProfile;
                    $isPreview = in_array($profile->id, $previewProfileIds, true);
                    $isShortlisted = in_array($profile->id, $shortlistedProfileIds, true);
                    $scheduledPayment = $scheduledPayments->get($profile->id);
                    $isScheduled = $scheduledPayment !== null;
                    $isLocked = ! $isUnlocked && ! $isPreview && ! $isScheduled && ! $isShortlisted;
                    $isApplied = in_array($profile->id, $appliedProfileIds, true);
                    $applicationId = $applicationIdByProfile[$profile->id] ?? null;
                    $profileUrl = $match->score >= $threshold || ! $applicationId
                        ? route('employer.vacancies.candidates.show', [$vacancy, $profile])
                        : route('employer.applications.show', $applicationId);
                    $initials = collect(explode(' ', trim($profile->user->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
                        ->join('');
                    $location = collect([$profile->city, $profile->country])->filter()->join(', ');
                @endphp

                <article @class([
                    'rounded-2xl border p-4 shadow-sm transition hover:border-brand-200 sm:p-5',
                    'border-emerald-200 bg-emerald-50/60' => $isScheduled,
                    'border-violet-200 bg-violet-50/60' => $isShortlisted && ! $isScheduled,
                    'border-brand-200/70 bg-brand-50/60' => $isPreview && ! $isShortlisted && ! $isScheduled,
                    'border-line bg-panel' => ! $isScheduled && ! $isShortlisted && ! $isPreview,
                ])>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            @if ($isLocked)
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-panel-strong text-ink-muted ring-1 ring-inset ring-line" aria-hidden="true">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                </span>

                                <div class="min-w-0">
                                    <span class="sr-only">{{ __('Locked candidate') }}</span>
                                    <span class="inline-block h-3 w-28 rounded bg-panel-strong blur-[3px]" aria-hidden="true"></span>
                                    <span class="mt-1.5 block h-2.5 w-40 rounded bg-panel-strong/80 blur-[2px]" aria-hidden="true"></span>
                                </div>
                            @else
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 ring-1 ring-inset ring-brand-200" aria-hidden="true">
                                    {{ $initials ?: '?' }}
                                </span>

                                <div class="min-w-0">
                                    <a href="{{ $profileUrl }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $profile->user->name }}</a>
                                    <p class="mt-0.5 truncate text-sm text-ink-muted">{{ $profile->headline ?: __('Student candidate') }}</p>

                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-muted">
                                        <span class="inline-flex items-center gap-1">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                            {{ $location ?: __('Not provided') }}
                                        </span>

                                        @if ($isShortlisted)
                                            <span class="inline-flex items-center gap-1 font-medium text-amber-700">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 3.75A1.75 1.75 0 0 1 6.75 2h6.5A1.75 1.75 0 0 1 15 3.75v13.5a.75.75 0 0 1-1.14.64L10 15.5l-3.86 2.39A.75.75 0 0 1 5 17.25V3.75Z" /></svg>
                                                {{ __('Shortlisted') }}
                                            </span>
                                        @endif
                                    </div>

                                    @if (($isPreview && ! $isUnlocked) || $isScheduled)
                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            @if ($isPreview && ! $isUnlocked)
                                                <x-badge variant="info">{{ __('Free preview') }}</x-badge>
                                            @endif

                                            @if ($isScheduled)
                                                <x-badge variant="success">
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                                    {{ __('Scheduled') }}@if ($scheduledPayment->scheduled_for) · {{ $scheduledPayment->scheduled_for->format('j M Y, H:i') }} @endif
                                                </x-badge>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 sm:shrink-0">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-inset ring-sky-200" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M6 20v-6M12 20V6M18 20v-9" /></svg>
                            </span>

                            <div>
                                <p class="text-[11px] font-semibold tracking-wide text-ink-muted uppercase">{{ __('Match score') }}</p>
                                <p class="mt-0.5 flex flex-wrap items-center gap-2">
                                    <span class="text-lg font-bold text-ink">{{ $match->score }}%</span>
                                    <x-badge :variant="$match->bandVariant()">{{ $match->bandLabel() }}</x-badge>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-2">
                            @if ($isLocked)
                                <x-badge variant="neutral">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                    {{ __('Locked') }}
                                </x-badge>
                                <span class="sr-only">{{ __('Hidden until unlocked') }}</span>
                            @elseif ($isApplied)
                                <x-badge variant="success">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                    {{ __('Applied') }}
                                </x-badge>
                            @else
                                <x-badge variant="neutral">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                    {{ __('Not applied') }}
                                </x-badge>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($isLocked)
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                                    {{ __('Unlock to view') }}
                                </span>
                            @else
                                <x-button :href="$profileUrl" variant="ghost">
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                    {{ __('View profile') }}
                                </x-button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">
            <x-pagination :paginator="$candidateMatches" />
        </div>
    @endif

    @if (! $isUnlocked && $remainingCandidateCount > 0)
        <div class="mt-5 flex flex-col gap-3 rounded-xl border border-line bg-panel-strong/40 p-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm leading-6 text-ink-muted">
                {{ trans_choice(':count more qualified candidate is locked until you unlock this vacancy.|:count more qualified candidates are locked until you unlock this vacancy.', $remainingCandidateCount) }}
            </p>

            <form method="POST" action="{{ route('employer.vacancies.candidates.unlock', $vacancy) }}">
                @csrf
                <x-button type="submit">{{ __('Unlock candidates & applicants') }}</x-button>
            </form>
        </div>
    @endif
</x-card>
