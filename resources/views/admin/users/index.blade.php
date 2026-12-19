<x-layouts.admin :title="__('Users')" :heading="__('User management')">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-stat-card :href="route('admin.users.index')" :label="__('Total accounts')" :value="number_format($counts['total'])" :description="__('All platform users')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="3.5" /><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 20c.8-3.2 2.9-5 5.5-5s4.7 1.8 5.5 5M16.5 5.2a3.5 3.5 0 0 1 0 5.9M17.8 15.3c1.9.5 3.1 2 3.7 4.7" /></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="sky" :href="route('admin.users.index', ['role' => 'student'])" :label="__('Job seekers')" :value="number_format($counts['students'])" :description="__('Student profiles')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="3.5" /><path stroke-linecap="round" stroke-linejoin="round" d="M5 20c1-3.5 3.5-5.2 7-5.2s6 1.7 7 5.2" /></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="violet" :href="route('admin.users.index', ['role' => 'employer'])" :label="__('Employers')" :value="number_format($counts['employers'])" :description="__('Company accounts')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="7.5" width="18" height="12" rx="2" /><path stroke-linecap="round" stroke-linejoin="round" d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3 13h18" /></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="emerald" :href="route('admin.users.index', ['role' => 'host'])" :label="__('Shared residents')" :value="number_format($counts['hosts'])" :description="__('Verified: :count', ['count' => number_format($counts['verified_hosts'])])">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.8 12 3l9 7.8M5.5 9.3V21h13V9.3M9.5 21v-5.5h5V21" /></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card tone="amber" :href="route('admin.users.index', ['status' => 'suspended'])" :label="__('Suspended accounts')" :value="number_format($counts['suspended'])" :description="__('Accounts currently blocked')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8.5" /><path stroke-linecap="round" d="m6 6 12 12" /></svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card :href="route('admin.users.index', ['host' => 'unverified'])" :label="__('Unverified shared residents')" :value="number_format($counts['unverified_hosts'])" :description="__('Need verification')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 2.5v6c0 4.4-2.9 7.4-7 9.5-4.1-2.1-7-5.1-7-9.5v-6L12 3Zm0 5v3.8m0 3v.4" /></svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <x-card :title="__('Find an account')" :description="__('Search by name or email, then narrow the list by role and account status.')">
        <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-4 lg:grid-cols-[minmax(0,1.5fr)_repeat(3,minmax(0,1fr))_auto] lg:items-end">
            <x-input name="search" :label="__('Search')" :value="$search" :placeholder="__('Name or email')" />

            <x-select name="role" :label="__('Role')">
                <option value="">{{ __('All roles') }}</option>
                @foreach ($roleOptions as $value => $label)
                    <option value="{{ $value }}" @selected($selectedRole?->value === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-select name="status" :label="__('Status')">
                <option value="all" @selected($status === 'all')>{{ __('All statuses') }}</option>
                <option value="active" @selected($status === 'active')>{{ __('Active') }}</option>
                <option value="suspended" @selected($status === 'suspended')>{{ __('Suspended') }}</option>
            </x-select>

            <x-select name="host" :label="__('Shared residence')">
                <option value="all" @selected($hostVerification === 'all')>{{ __('All verification states') }}</option>
                <option value="verified" @selected($hostVerification === 'verified')>{{ __('Verified') }}</option>
                <option value="unverified" @selected($hostVerification === 'unverified')>{{ __('Unverified') }}</option>
            </x-select>

            <div class="flex gap-2">
                <x-button type="submit">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4.5h16l-6.3 8v5.2L10.3 20v-7.5L4 4.5Z" /></svg>
                    {{ __('Apply filters') }}
                </x-button>
                <x-button :href="route('admin.users.index')" variant="secondary">{{ __('Reset') }}</x-button>
            </div>
        </form>
    </x-card>

    <x-card :title="__('Accounts')" :description="__('Manage employer, job seeker, shared residence, and administrator accounts.')">
        @if ($users->isEmpty())
            <x-empty-state :title="__('No accounts found')" :description="__('Try a different search or clear the filters to see all users.')">
                <x-slot:action>
                    <x-button :href="route('admin.users.index')" variant="secondary">{{ __('Clear filters') }}</x-button>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="space-y-4">
                @foreach ($users as $user)
                    @php
                        $initials = collect(explode(' ', trim($user->name)))
                            ->filter()
                            ->take(2)
                            ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
                            ->join('');
                        $isHost = $user->role === \App\Enums\UserRole::Host;
                    @endphp

                    <article @class([
                        'rounded-2xl border p-4 shadow-sm transition hover:border-brand-200 sm:p-5',
                        'border-rose-200 bg-rose-50/60' => $user->isSuspended(),
                        'border-line bg-panel' => ! $user->isSuspended(),
                    ])>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 ring-1 ring-inset ring-brand-200" aria-hidden="true">
                                    {{ $initials ?: '?' }}
                                </span>

                                <div class="min-w-0">
                                    <a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $user->name }}</a>
                                    <p class="mt-1 inline-flex max-w-full items-center gap-1.5 text-xs text-ink-muted">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" /><path stroke-linecap="round" stroke-linejoin="round" d="m3.5 7 8.5 6 8.5-6" /></svg>
                                        <span class="truncate">{{ $user->email }}</span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                <x-badge variant="brand">
                                    @switch($user->role)
                                        @case(\App\Enums\UserRole::Employer)
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="7.5" width="18" height="12" rx="2" /><path stroke-linecap="round" stroke-linejoin="round" d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3 13h18" /></svg>
                                        @break

                                        @case(\App\Enums\UserRole::Host)
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.8 12 3l9 7.8M5.5 9.3V21h13V9.3M9.5 21v-5.5h5V21" /></svg>
                                        @break

                                        @case(\App\Enums\UserRole::Admin)
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 2.5v6c0 4.4-2.9 7.4-7 9.5-4.1-2.1-7-5.1-7-9.5v-6L12 3Z" /></svg>
                                        @break

                                        @default
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="3.5" /><path stroke-linecap="round" stroke-linejoin="round" d="M5 20c1-3.5 3.5-5.2 7-5.2s6 1.7 7 5.2" /></svg>
                                    @endswitch
                                    {{ $user->role?->registrationLabel() ?? __('Member') }}
                                </x-badge>

                                @if ($user->isSuspended())
                                    <x-badge variant="danger">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8.5" /><path stroke-linecap="round" d="m6 6 12 12" /></svg>
                                        {{ __('Suspended') }}
                                    </x-badge>
                                @else
                                    <x-badge variant="success">
                                        <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                        {{ __('Active') }}
                                    </x-badge>
                                @endif

                                @if ($isHost)
                                    @if ($user->isVerifiedHost())
                                        <x-badge variant="success">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 2.5v6c0 4.4-2.9 7.4-7 9.5-4.1-2.1-7-5.1-7-9.5v-6L12 3Zm-2 8.8 2 2 3.5-4" /></svg>
                                            {{ __('Verified') }}
                                        </x-badge>
                                    @else
                                        <x-badge variant="warning">
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 2.5v6c0 4.4-2.9 7.4-7 9.5-4.1-2.1-7-5.1-7-9.5v-6L12 3Zm0 5v3.8m0 3v.4" /></svg>
                                            {{ __('Unverified') }}
                                        </x-badge>
                                    @endif
                                @else
                                    <span class="text-sm text-ink-muted">{{ __('Not applicable') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 flex flex-col gap-3 border-t border-line pt-3 sm:flex-row sm:items-center sm:justify-between">
                            <span class="inline-flex items-center gap-1.5 text-sm text-ink-muted">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                                {{ __('Joined') }} {{ $user->created_at->format('j M Y') }}
                            </span>

                            <div class="flex flex-wrap items-center gap-2">
                                @if (! $user->isAdmin() && auth()->user()?->canAccessAdminSegment('chat', 'manage'))
                                    <form method="POST" action="{{ route('admin.chats.start', $user) }}">
                                        @csrf
                                        <x-button type="submit" variant="secondary">{{ __('Chat') }}</x-button>
                                    </form>
                                @endif

                                <x-button :href="route('admin.users.show', $user)" variant="ghost">
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                                    {{ __('View account') }}
                                </x-button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-4">
                <x-pagination :paginator="$users" />
            </div>
        @endif
    </x-card>
</x-layouts.admin>
