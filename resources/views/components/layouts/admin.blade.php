@props([
    'title' => null,
    'heading' => null,
])

<x-layouts.app :title="$title">
    <div class="mx-auto grid w-full max-w-7xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[15rem_minmax(0,1fr)] lg:px-8">
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="rounded-2xl border border-line bg-panel p-4 shadow-card">
                <p class="px-2 text-xs font-semibold uppercase tracking-[0.18em] text-ink-muted">{{ __('Admin console') }}</p>

                <nav class="mt-4 space-y-1" aria-label="{{ __('Admin navigation') }}">
                    @if (auth()->user()?->canAccessAdminSegment('overview'))
                    <a href="{{ route('admin.dashboard') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.dashboard'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.dashboard'),
                    ]) @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-brand-100 text-brand-700 ring-brand-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M3.5 10.5 10 4l6.5 6.5M5.5 9v6.5h9V9" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Overview') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('users'))
                    <a href="{{ route('admin.users.index') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.users.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.users.*'),
                    ]) @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-sky-100 text-sky-700 ring-sky-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M7.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM2.5 16.5c0-2.2 2.2-4 5-4s5 1.8 5 4M13 8.5a2 2 0 1 0 0-4M13.5 12.5c2.1.2 4 1.8 4 4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Users') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('chat'))
                    <a href="{{ route('admin.chats.index') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.chats.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.chats.*'),
                    ]) @if (request()->routeIs('admin.chats.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-violet-100 text-violet-700 ring-violet-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 5.5h12v7H8.5L5.5 15v-2.5H4v-7Z" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Chats') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('billing'))
                    <div>
                        <div @class([
                            'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                            'text-ink' => request()->routeIs('admin.billing.*'),
                            'text-ink-muted' => ! request()->routeIs('admin.billing.*'),
                        ])>
                            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-emerald-100 text-emerald-700 ring-emerald-200" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M4.5 3.5h11v13l-2.75-1.8L10 16.5l-2.75-1.8L4.5 16.5v-13Z" stroke-linejoin="round" />
                                <path d="M7.5 7h5M7.5 10.5h3" stroke-linecap="round" />
                            </svg>
                            </span>
                            {{ __('Billing') }}
                        </div>

                        <div class="mt-1 space-y-1 pl-9">
                            <a href="{{ route('admin.billing.index', ['segment' => 'vacancy']) }}" @class([
                                'block rounded-lg px-3 py-1.5 text-sm transition',
                                'bg-brand-50 font-medium text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.billing.index') && request()->query('segment', 'vacancy') === 'vacancy',
                                'text-ink-muted hover:bg-panel-strong hover:text-ink' => !(request()->routeIs('admin.billing.index') && request()->query('segment', 'vacancy') === 'vacancy'),
                            ]) @if (request()->routeIs('admin.billing.index') && request()->query('segment', 'vacancy') === 'vacancy') aria-current="page" @endif>
                                {{ __('Vacancy Payment') }}
                            </a>

                            <a href="{{ route('admin.billing.index', ['segment' => 'jobseeker']) }}" @class([
                                'block rounded-lg px-3 py-1.5 text-sm transition',
                                'bg-violet-50 font-medium text-violet-800 ring-1 ring-inset ring-violet-100' => request()->query('segment') === 'jobseeker',
                                'text-ink-muted hover:bg-panel-strong hover:text-ink' => request()->query('segment') !== 'jobseeker',
                            ]) @if (request()->query('segment') === 'jobseeker') aria-current="page" @endif>
                                {{ __('Job Seeker Payment') }}
                            </a>
                        </div>
                    </div>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('refunds'))
                    <div>
                        <div @class([
                            'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                            'text-ink' => request()->routeIs('admin.refunds.*'),
                            'text-ink-muted' => ! request()->routeIs('admin.refunds.*'),
                        ])>
                            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-rose-100 text-rose-700 ring-rose-200" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M4 10a6 6 0 1 0 1.76-4.24M4 4v4h4" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            </span>
                            {{ __('Refunds') }}
                        </div>

                        <div class="mt-1 space-y-1 pl-9">
                            <a href="{{ route('admin.refunds.index', ['segment' => 'pending']) }}" @class([
                                'block rounded-lg px-3 py-1.5 text-sm transition',
                                'bg-amber-50 font-medium text-amber-800 ring-1 ring-inset ring-amber-100' => request()->routeIs('admin.refunds.index') && request()->query('segment', 'pending') === 'pending',
                                'text-ink-muted hover:bg-panel-strong hover:text-ink' => !(request()->routeIs('admin.refunds.index') && request()->query('segment', 'pending') === 'pending'),
                            ]) @if (request()->routeIs('admin.refunds.index') && request()->query('segment', 'pending') === 'pending') aria-current="page" @endif>
                                {{ __('Pending') }}
                            </a>

                            <a href="{{ route('admin.refunds.index', ['segment' => 'refunded']) }}" @class([
                                'block rounded-lg px-3 py-1.5 text-sm transition',
                                'bg-sky-50 font-medium text-sky-800 ring-1 ring-inset ring-sky-100' => request()->query('segment') === 'refunded',
                                'text-ink-muted hover:bg-panel-strong hover:text-ink' => request()->query('segment') !== 'refunded',
                            ]) @if (request()->query('segment') === 'refunded') aria-current="page" @endif>
                                {{ __('Refunded') }}
                            </a>
                        </div>
                    </div>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('meeting_requests'))
                    <a href="{{ route('admin.meeting-requests.index') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.meeting-requests.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.meeting-requests.*'),
                    ]) @if (request()->routeIs('admin.meeting-requests.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-orange-100 text-orange-700 ring-orange-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 5h12v11H4V5ZM4 8h12M7 3.5v3M13 3.5v3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Meeting requests') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('housing'))
                    <a href="{{ route('admin.properties.index') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.properties.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.properties.*'),
                    ]) @if (request()->routeIs('admin.properties.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-teal-100 text-teal-700 ring-teal-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M3.5 9 10 3.5 16.5 9v7h-13V9ZM10 16.5v-5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Housing listings') }}
                    </a>
                    <a href="{{ route('admin.accommodation-payments.index') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.accommodation-payments.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.accommodation-payments.*'),
                    ]) @if (request()->routeIs('admin.accommodation-payments.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-cyan-100 text-cyan-700 ring-cyan-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M12 3.5 20 7l-8 3.5L4 7l8-3.5ZM5.5 9v5c1.8 1.8 4.1 2.8 6.5 2.8s4.7-1 6.5-2.8V9M12 10.5V17" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Reservation payments') }}
                    </a>
                    <a href="{{ route('admin.reservation-cancellations.index') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.reservation-cancellations.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.reservation-cancellations.*'),
                    ]) @if (request()->routeIs('admin.reservation-cancellations.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-amber-100 text-amber-700 ring-amber-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M6 3.5h9L18.5 7v13H6V3.5ZM13.5 3.5V8H18M9 12h6M9 15.5h4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Cancellation requests') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('pages'))
                    <a href="{{ route('admin.pages.index') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.pages.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.pages.*'),
                    ]) @if (request()->routeIs('admin.pages.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-indigo-100 text-indigo-700 ring-indigo-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M5 3h7l3 3v11H5V3Z" stroke-linejoin="round" />
                            <path d="M12 3v3h3M7.5 10h5M7.5 13h5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Pages') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('google_login'))
                    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Services') }}</p>

                    <a href="{{ route('admin.services.google-login.edit') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.services.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.services.*'),
                    ]) @if (request()->routeIs('admin.services.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-red-100 text-red-600 ring-red-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M10 2.8a3.2 3.2 0 1 0 0 6.4 3.2 3.2 0 0 0 0-6.4ZM10 2.8v3.4M17.2 10a3.2 3.2 0 1 0-6.4 0 3.2 3.2 0 0 0 6.4 0ZM10 17.2a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4Z" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Google Login') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('payment_mode_paypal') || auth()->user()?->canAccessAdminSegment('payment_mode_fonepay'))
                    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Payment mode') }}</p>

                    @if (auth()->user()?->canAccessAdminSegment('payment_mode_paypal'))
                    <a href="{{ route('admin.payment-mode.paypal.edit') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.payment-mode.paypal.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.payment-mode.paypal.*'),
                    ]) @if (request()->routeIs('admin.payment-mode.paypal.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-xs font-semibold bg-blue-100 text-blue-700 ring-1 ring-inset ring-blue-200" aria-hidden="true">P</span>
                        {{ __('PayPal') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('payment_mode_fonepay'))
                    <a href="{{ route('admin.payment-mode.fonepay.edit') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.payment-mode.fonepay.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.payment-mode.fonepay.*'),
                    ]) @if (request()->routeIs('admin.payment-mode.fonepay.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-xs font-semibold bg-emerald-100 text-emerald-700 ring-1 ring-inset ring-emerald-200" aria-hidden="true">F</span>
                        {{ __('Fonepay') }}
                    </a>
                    @endif
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('settings'))
                    <a href="{{ route('admin.settings.edit') }}" @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                        'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.settings.*'),
                        'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.settings.*'),
                    ]) @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif>
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-slate-100 text-slate-600 ring-slate-200" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M10 7.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z" />
                            <path d="m8.8 3.5.3-1h1.8l.3 1 .8.4.9-.6 1.3 1.3-.6.9.4.8 1 .3v1.8l-1 .3-.4.8.6.9-1.3 1.3-.9-.6-.8.4-.3 1H9.1l-.3-1-.8-.4-.9.6-1.3-1.3.6-.9-.4-.8-1-.3V7.6l1-.3.4-.8-.6-.9 1.3-1.3.9.6.8-.4Z" stroke-linejoin="round" />
                        </svg>
                        </span>
                        {{ __('Settings') }}
                    </a>
                    @endif

                    @if (auth()->user()?->canAccessAdminSegment('role_management'))
                    <div>
                        <div @class([
                            'flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium transition',
                            'text-ink' => request()->routeIs('admin.role-management.*'),
                            'text-ink-muted' => ! request()->routeIs('admin.role-management.*'),
                        ])>
                            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg ring-1 ring-inset bg-violet-100 text-violet-700 ring-violet-200" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path d="M10 2.5 16 4.8v5.2c0 3.6-2.5 6.2-6 7.5-3.5-1.3-6-3.9-6-7.5V4.8L10 2.5ZM13 8l-4 4-2-2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            </span>
                            {{ __('Role Management') }}
                        </div>

                        <div class="mt-1 space-y-1 pl-9">
                            <a href="{{ route('admin.role-management.roles.index') }}" @class([
                                'block rounded-lg px-3 py-1.5 text-sm transition',
                                'bg-brand-50 font-medium text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('admin.role-management.roles.*'),
                                'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.role-management.roles.*'),
                            ]) @if (request()->routeIs('admin.role-management.roles.*')) aria-current="page" @endif>
                                {{ __('Role Manage') }}
                            </a>

                            <a href="{{ route('admin.role-management.staff.index') }}" @class([
                                'block rounded-lg px-3 py-1.5 text-sm transition',
                                'bg-violet-50 font-medium text-violet-800 ring-1 ring-inset ring-violet-100' => request()->routeIs('admin.role-management.staff.*'),
                                'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('admin.role-management.staff.*'),
                            ]) @if (request()->routeIs('admin.role-management.staff.*')) aria-current="page" @endif>
                                {{ __('Staff Manage') }}
                            </a>
                        </div>
                    </div>
                    @endif
                </nav>

                <div class="mt-6 space-y-3 border-t border-line pt-4">
                    <x-badge variant="brand">{{ __('Admin console') }}</x-badge>
                    <p class="text-xs leading-5 text-ink-muted">{{ __('Manage user access, shared residence verification, and platform settings.') }}</p>
                </div>
            </div>
        </aside>

        <section class="min-w-0">
            <header class="mb-6">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-700">{{ __('Administration') }}</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $heading ?? $title ?? __('Admin dashboard') }}</h1>
            </header>

            <div class="space-y-6">
                {{ $slot }}
            </div>
        </section>
    </div>
</x-layouts.app>
