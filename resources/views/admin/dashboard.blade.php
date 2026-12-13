<x-layouts.admin :title="__('Admin dashboard')" :heading="__('Platform overview')">
    @if (auth()->user()?->canAccessAdminSegment('users'))
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card :href="route('admin.users.index')" :label="__('Total users')" :value="number_format($counts['users'])" :description="__('All platform accounts')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M7.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM2.5 16.5c0-2.2 2.2-4 5-4s5 1.8 5 4M13 8.5a2 2 0 1 0 0-4M13.5 12.5c2.1.2 4 1.8 4 4" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card :href="route('admin.users.index', ['role' => 'student'])" :label="__('Job seekers')" :value="number_format($counts['students'])" :description="__('Student accounts')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M10 10.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM4.5 16.5c0-2.2 2.2-4 5.5-4s5.5 1.8 5.5 4" stroke-linecap="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card :href="route('admin.users.index', ['role' => 'employer'])" :label="__('Employers')" :value="number_format($counts['employers'])" :description="__('Company accounts')">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M4 5.5h12v10H4v-10ZM7 5.5V4h6v1.5M4 9h12" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card :href="route('admin.users.index', ['role' => 'host'])" :label="__('Shared residents')" :value="number_format($counts['hosts'])" :description="__('Verified: :count', ['count' => number_format($counts['verified_hosts'])])">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="m3.5 8.5 6.5-5 6.5 5v8h-13v-8Z" stroke-linejoin="round" />
                    <path d="M8 16.5v-5h4v5" stroke-linejoin="round" />
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>
    @endif

    @if (auth()->user()?->canAccessAdminSegment('billing') || auth()->user()?->canAccessAdminSegment('refunds'))
    <x-card
        :title="__('Collected funds by month')"
        :description="__('Vacancy payments + jobseeker appointment deposits collected, and jobseeker refunds, last 12 months (:range). Amounts are summed as recorded across currencies.', ['range' => $chartRangeLabel])"
    >
        <x-line-chart
            :months="$chartMonths"
            :series="[
                ['label' => __('Total collected'), 'values' => $chartTotals, 'total' => $chartTotalLabel],
                ['label' => __('Refunded'), 'values' => $chartRefunded, 'total' => $chartRefundedLabel],
            ]"
            :currency-symbol="$chartCurrencySymbol"
        />
    </x-card>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        @if (auth()->user()?->canAccessAdminSegment('users'))
        <x-card
            class="lg:col-span-2"
            :title="__('Account oversight')"
            :description="__('Review accounts that need attention and keep access controls up to date.')"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <a href="{{ route('admin.users.index', ['status' => 'suspended']) }}" class="rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-rose-200 hover:bg-rose-50/50">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-ink">{{ __('Suspended accounts') }}</span>
                        <x-badge variant="danger">{{ number_format($counts['suspended']) }}</x-badge>
                    </div>
                    <p class="mt-2 text-xs leading-5 text-ink-muted">{{ __('Accounts blocked from signing in until an admin restores them.') }}</p>
                </a>

                <a href="{{ route('admin.users.index', ['host' => 'unverified']) }}" class="rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-amber-200 hover:bg-amber-50/50">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium text-ink">{{ __('Unverified shared residents') }}</span>
                        <x-badge variant="warning">{{ number_format($counts['unverified_hosts']) }}</x-badge>
                    </div>
                    <p class="mt-2 text-xs leading-5 text-ink-muted">{{ __('Shared residence accounts without verification access.') }}</p>
                </a>
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <x-button :href="route('admin.users.index', ['status' => 'suspended'])">{{ __('Review suspended') }}</x-button>
                <x-button :href="route('admin.users.index', ['host' => 'unverified'])" variant="secondary">{{ __('Review unverified hosts') }}</x-button>
            </div>
        </x-card>
        @endif

        @if (auth()->user()?->canAccessAdminSegment('users') || auth()->user()?->canAccessAdminSegment('billing') || auth()->user()?->canAccessAdminSegment('meeting_requests') || auth()->user()?->canAccessAdminSegment('settings') || auth()->user()?->canAccessAdminSegment('role_management'))
        <x-card :title="__('Admin tools')" :description="__('Jump to common management tasks.')">
            <div class="space-y-3">
                @if (auth()->user()?->canAccessAdminSegment('users'))
                <a href="{{ route('admin.users.index') }}" class="block rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-brand-50/50">
                    <p class="text-sm font-semibold text-ink">{{ __('Manage users') }}</p>
                    <p class="mt-1 text-xs leading-5 text-ink-muted">{{ __('Search accounts, review profiles, suspend access, and verify shared residences.') }}</p>
                </a>
                @endif

                @if (auth()->user()?->canAccessAdminSegment('billing'))
                <a href="{{ route('admin.billing.index') }}" class="block rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-brand-50/50">
                    <p class="text-sm font-semibold text-ink">{{ __('Billing & collected funds') }}</p>
                    <p class="mt-1 text-xs leading-5 text-ink-muted">{{ __('Review vacancy payments, collected funds, and monthly revenue trends.') }}</p>
                </a>
                @endif

                @if (auth()->user()?->canAccessAdminSegment('meeting_requests'))
                <a href="{{ route('admin.meeting-requests.index') }}" class="block rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-violet-200 hover:bg-violet-50/50">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-ink">{{ __('Meeting requests') }}</p>
                        <x-badge variant="warning">{{ number_format($counts['meeting_requests']) }} {{ __('pending') }}</x-badge>
                    </div>
                    <p class="mt-1 text-xs leading-5 text-ink-muted">{{ __('Arrange meetings requested by employers for their shortlisted candidates.') }}</p>
                </a>
                @endif

                @if (auth()->user()?->canAccessAdminSegment('settings'))
                <a href="{{ route('admin.settings.edit') }}" class="block rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-brand-50/50">
                    <p class="text-sm font-semibold text-ink">{{ __('Platform settings') }}</p>
                    <p class="mt-1 text-xs leading-5 text-ink-muted">{{ __('Configure candidate unlock pricing and currency.') }}</p>
                </a>
                @endif

                @if (auth()->user()?->canAccessAdminSegment('role_management'))
                <a href="{{ route('admin.role-management.roles.index') }}" class="block rounded-xl border border-line bg-panel-strong/40 p-4 transition hover:border-brand-200 hover:bg-brand-50/50">
                    <p class="text-sm font-semibold text-ink">{{ __('Role Management') }}</p>
                    <p class="mt-1 text-xs leading-5 text-ink-muted">{{ __('Create staff roles and assign admin users to them.') }}</p>
                </a>
                @endif
            </div>
        </x-card>
        @endif
    </div>
</x-layouts.admin>
