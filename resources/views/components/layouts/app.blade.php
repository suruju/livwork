@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title.' | ' : '' }}{{ config('app.name', 'LivWork') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-canvas text-ink">
        @php($headerPhotoUrl = auth()->user()?->profilePhotoUrl())
        <div class="flex min-h-screen flex-col">
            <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 border-b border-line/80 bg-panel/85 backdrop-blur-xl">
                <div class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-black text-white shadow-lg shadow-brand-950/10">LR</span>
                        <span class="text-base font-semibold tracking-tight text-ink">LivWork</span>
                    </a>

                    <nav class="hidden items-center gap-1 md:flex" aria-label="{{ __('Primary navigation') }}">
                        <a href="{{ url('/') }}" @class([
                            'rounded-lg px-3 py-2 text-sm font-medium transition',
                            'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->is('/'),
                            'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->is('/'),
                        ]) @if (request()->is('/')) aria-current="page" @endif>
                            {{ __('Home') }}
                        </a>

                        <a href="{{ route('jobs.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm font-medium transition',
                            'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('jobs.*'),
                            'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('jobs.*'),
                        ]) @if (request()->routeIs('jobs.*')) aria-current="page" @endif>
                            {{ __('Jobs') }}
                        </a>

                        <a href="{{ route('housing.index') }}" @class([
                            'rounded-lg px-3 py-2 text-sm font-medium transition',
                            'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('housing.*'),
                            'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('housing.*'),
                        ]) @if (request()->routeIs('housing.*')) aria-current="page" @endif>
                            {{ __('Housing') }}
                        </a>

                        @auth
                            <a href="{{ route('home') }}" @class([
                                'rounded-lg px-3 py-2 text-sm font-medium transition',
                                'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('home') || request()->routeIs('student.*') || request()->routeIs('employer.*') || request()->routeIs('host.*') || request()->routeIs('admin.*'),
                                'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('home') && ! request()->routeIs('student.*') && ! request()->routeIs('employer.*') && ! request()->routeIs('host.*') && ! request()->routeIs('admin.*'),
                            ]) @if (request()->routeIs('home') || request()->routeIs('student.*') || request()->routeIs('employer.*') || request()->routeIs('host.*') || request()->routeIs('admin.*')) aria-current="page" @endif>
                                {{ __('Dashboard') }}
                            </a>

                            @if (! auth()->user()->isAdmin())
                                <a href="{{ route('messages.index') }}" @class([
                                    'rounded-lg px-3 py-2 text-sm font-medium transition',
                                    'bg-brand-50 text-brand-800 ring-1 ring-inset ring-brand-100' => request()->routeIs('messages.*'),
                                    'text-ink-muted hover:bg-panel-strong hover:text-ink' => ! request()->routeIs('messages.*'),
                                ]) @if (request()->routeIs('messages.*')) aria-current="page" @endif>
                                    {{ __('Chat') }}
                                </a>
                            @endif
                        @endauth
                    </nav>

                    <div class="hidden items-center gap-3 md:flex">
                        @guest
                            <a href="{{ route('login') }}" class="rounded-xl px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-panel-strong hover:text-ink">
                                {{ __('Log in') }}
                            </a>
                            <x-button :href="route('register')">{{ __('Get started') }}</x-button>
                        @else
                            <x-notification-bell :notifications="$headerNotifications ?? collect()" :unread-count="$headerUnreadCount ?? 0" />

                            <div x-data="{ open: false }" class="relative">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-xl border border-line bg-panel px-2.5 py-2 text-sm text-ink shadow-sm transition hover:border-brand-200 hover:bg-panel-strong/60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                                    x-on:click="open = !open"
                                    x-bind:aria-expanded="open.toString()"
                                >
                                    @if ($headerPhotoUrl)
                                        <img src="{{ $headerPhotoUrl }}" alt="" class="h-7 w-7 shrink-0 rounded-lg object-cover">
                                    @else
                                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-brand-100 text-xs font-bold text-brand-700">
                                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                        </span>
                                    @endif
                                    <span class="max-w-32 truncate">{{ auth()->user()->name }}</span>
                                    <svg class="h-4 w-4 text-ink-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="m6 8 4 4 4-4" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </button>

                                <div
                                    x-show="open"
                                    x-cloak
                                    x-transition
                                    x-on:click.outside="open = false"
                                    class="absolute right-0 mt-2 w-64 overflow-hidden rounded-2xl border border-line bg-panel shadow-popover"
                                >
                                    <div class="border-b border-line bg-panel-strong/40 px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            @if ($headerPhotoUrl)
                                                <img src="{{ $headerPhotoUrl }}" alt="" class="h-10 w-10 shrink-0 rounded-xl object-cover">
                                            @else
                                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-sm font-bold text-brand-700">
                                                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                                                <p class="truncate text-xs text-ink-muted">{{ auth()->user()->email }}</p>
                                            </div>
                                        </div>

                                        <x-badge variant="brand" class="mt-3">
                                            {{ auth()->user()->role?->label() ?? __('Member') }}
                                        </x-badge>
                                    </div>

                                    <div class="p-2">
                                        <a href="{{ route('home') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                            {{ __('Go to dashboard') }}
                                        </a>

                                        @if (! auth()->user()->isAdmin())
                                            <a href="{{ route('messages.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Chat with admin') }}
                                            </a>
                                        @endif

                                        <a href="{{ route('account.settings') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                            {{ __('Account settings') }}
                                        </a>

                                        @if (auth()->user()->isStudent())
                                            <a href="{{ route('student.matches.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('My matches') }}
                                            </a>

                                            <a href="{{ route('student.applications.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('My applications') }}
                                            </a>

                                            <a href="{{ route('student.appointments.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Pending appointments') }}
                                            </a>

                                            <a href="{{ route('student.housing-inquiries.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Housing inquiries') }}
                                            </a>

                                            <a href="{{ route('student.profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('My profile') }}
                                            </a>
                                        @endif

                                        @if (auth()->user()->isEmployer())
                                            <a href="{{ route('employer.vacancies.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Manage vacancies') }}
                                            </a>

                                            <a href="{{ route('employer.company.edit') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Company profile') }}
                                            </a>
                                        @endif

                                        @if (auth()->user()->isAdmin())
                                            <a href="{{ route('admin.dashboard') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Admin console') }}
                                            </a>

                                            @if (auth()->user()->canAccessAdminSegment('users'))
                                            <a href="{{ route('admin.users.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Manage users') }}
                                            </a>
                                            @endif

                                            @if (auth()->user()->canAccessAdminSegment('chat'))
                                            <a href="{{ route('admin.chats.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Chats') }}
                                            </a>
                                            @endif
                                        @endif

                                        @if (auth()->user()->isVerifiedHost())
                                            <a href="{{ route('host.dashboard') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Host dashboard') }}
                                            </a>

                                            <a href="{{ route('host.properties.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Manage listings') }}
                                            </a>

                                            <a href="{{ route('host.inquiries.index') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Housing inquiries') }}
                                            </a>

                                            <a href="{{ route('host.profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                                {{ __('Host profile') }}
                                            </a>
                                        @endif

                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="mt-1 block w-full rounded-lg px-3 py-2 text-left text-sm text-rose-600 transition hover:bg-rose-50">
                                                {{ __('Sign out') }}
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endguest
                    </div>

                    @auth
                        <x-notification-bell :notifications="$headerNotifications ?? collect()" :unread-count="$headerUnreadCount ?? 0" class="md:hidden" />
                    @endauth

                    <button
                        type="button"
                        class="rounded-xl border border-line bg-panel p-2 text-ink-muted shadow-sm transition hover:border-brand-200 hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 md:hidden"
                        x-on:click="mobileOpen = !mobileOpen"
                        x-bind:aria-expanded="mobileOpen.toString()"
                        aria-controls="mobile-navigation"
                        aria-label="{{ __('Toggle navigation') }}"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M3 5.5h14M3 10h14M3 14.5h14" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                <div id="mobile-navigation" x-show="mobileOpen" x-cloak x-transition class="border-t border-line/80 bg-panel px-4 py-4 md:hidden">
                    <nav class="space-y-1" aria-label="{{ __('Mobile navigation') }}">
                        @auth
                            <div class="mb-2 flex items-center gap-3 rounded-xl border border-line bg-panel-strong/50 px-3 py-3">
                                @if ($headerPhotoUrl)
                                    <img src="{{ $headerPhotoUrl }}" alt="" class="h-10 w-10 shrink-0 rounded-xl object-cover">
                                @else
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-100 text-sm font-bold text-brand-700">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                                    <p class="truncate text-xs text-ink-muted">{{ auth()->user()->email }}</p>
                                </div>
                            </div>
                        @endauth

                        <a href="{{ url('/') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800" @if (request()->is('/')) aria-current="page" @endif>
                            {{ __('Home') }}
                        </a>

                        <a href="{{ route('jobs.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800" @if (request()->routeIs('jobs.*')) aria-current="page" @endif>
                            {{ __('Jobs') }}
                        </a>

                        <a href="{{ route('housing.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800" @if (request()->routeIs('housing.*')) aria-current="page" @endif>
                            {{ __('Housing') }}
                        </a>

                        @auth
                            <a href="{{ route('home') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800" @if (request()->routeIs('home') || request()->routeIs('student.*') || request()->routeIs('employer.*') || request()->routeIs('host.*') || request()->routeIs('admin.*')) aria-current="page" @endif>
                                {{ __('Dashboard') }}
                            </a>

                            @if (! auth()->user()->isAdmin())
                                <a href="{{ route('messages.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800" @if (request()->routeIs('messages.*')) aria-current="page" @endif>
                                    {{ __('Chat with admin') }}
                                </a>
                            @endif

                            <p class="px-3 pt-3 text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Workspace') }}</p>

                            @if (auth()->user()->isStudent())
                                <a href="{{ route('student.matches.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Matches') }}
                                </a>

                                <a href="{{ route('student.applications.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Applications') }}
                                </a>

                                <a href="{{ route('student.appointments.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Pending appointments') }}
                                </a>

                                <a href="{{ route('student.housing-inquiries.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Housing inquiries') }}
                                </a>

                                <a href="{{ route('student.profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('My profile') }}
                                </a>
                            @endif

                            @if (auth()->user()->isEmployer())
                                <a href="{{ route('employer.vacancies.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Vacancies') }}
                                </a>

                                <a href="{{ route('employer.company.edit') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Company profile') }}
                                </a>
                            @endif

                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Admin') }}
                                </a>

                                @if (auth()->user()->canAccessAdminSegment('users'))
                                <a href="{{ route('admin.users.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Manage users') }}
                                </a>
                                @endif

                                @if (auth()->user()->canAccessAdminSegment('chat'))
                                <a href="{{ route('admin.chats.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Chats') }}
                                </a>
                                @endif
                            @endif

                            @if (auth()->user()->isVerifiedHost())
                                <a href="{{ route('host.dashboard') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Host dashboard') }}
                                </a>

                                <a href="{{ route('host.properties.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Manage listings') }}
                                </a>

                                <a href="{{ route('host.inquiries.index') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Housing inquiries') }}
                                </a>

                                <a href="{{ route('host.profile.edit') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                    {{ __('Host profile') }}
                                </a>
                            @endif

                            <a href="{{ route('account.settings') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-brand-50 hover:text-brand-800">
                                {{ __('Account settings') }}
                            </a>

                            <form method="POST" action="{{ route('logout') }}" class="pt-2">
                                @csrf
                                <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                                    {{ __('Sign out') }}
                                </button>
                            </form>
                        @else
                            <div class="flex gap-2 pt-2">
                                <x-button :href="route('login')" variant="secondary" class="flex-1">{{ __('Log in') }}</x-button>
                                <x-button :href="route('register')" class="flex-1">{{ __('Get started') }}</x-button>
                            </div>
                        @endauth
                    </nav>
                </div>
            </header>

            @if (session('status'))
                <div
                    x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 4000)"
                    x-show="show"
                    x-transition
                    class="fixed right-4 bottom-4 z-50 flex max-w-sm items-start gap-3 rounded-2xl border border-emerald-200 bg-white px-4 py-3 shadow-popover"
                    role="status"
                >
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="10" cy="10" r="7.5" />
                        <path d="m6.5 10.2 2.3 2.3 4.7-5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <p class="text-sm font-medium text-ink">{{ session('status') }}</p>
                    <button type="button" class="ml-2 shrink-0 text-ink-muted transition hover:text-ink" x-on:click="show = false" aria-label="{{ __('Dismiss') }}">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="m6 6 8 8M14 6l-8 8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            @endif

            <main class="flex-1">
                {{ $slot }}
            </main>

            @guest
                <x-site-footer />
            @else
                <footer class="border-t border-line/80 bg-panel">
                    <div class="mx-auto flex w-full max-w-7xl flex-col gap-2 px-4 py-6 text-sm text-ink-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                        <p>&copy; {{ date('Y') }} {{ config('app.name', 'LivWork') }}. {{ __('Built for international students.') }}</p>
                        <p>{{ __('Jobs, housing, and a softer landing.') }}</p>
                    </div>
                </footer>
            @endguest
        </div>

    </body>
</html>
