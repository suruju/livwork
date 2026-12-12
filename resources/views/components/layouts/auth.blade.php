@props([
    'title' => null,
    'heading' => null,
    'subheading' => null,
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
    <body class="min-h-screen bg-canvas text-ink">
        <div class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
            <aside class="relative hidden overflow-hidden border-r border-line bg-gradient-to-br from-brand-50 via-panel to-emerald-100/70 px-10 py-12 lg:flex lg:flex-col lg:justify-between xl:px-16">
                <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
                    <div class="absolute -left-24 top-24 h-80 w-80 rounded-full bg-brand-200/40 blur-3xl"></div>
                    <div class="absolute -bottom-24 right-0 h-80 w-80 translate-x-1/3 rounded-full bg-emerald-200/40 blur-3xl"></div>
                </div>

                <a href="{{ url('/') }}" class="relative inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-black text-white shadow-lg shadow-brand-950/10">LR</span>
                    <span class="text-base font-semibold tracking-tight text-ink">LivWork</span>
                </a>

                <div class="relative max-w-lg">
                    <x-badge variant="brand">{{ __('For international students') }}</x-badge>

                    <p class="mt-5 text-4xl font-semibold tracking-tight text-ink xl:text-5xl">
                        {{ __('Land your job. Find your room.') }}
                        <span class="text-brand-700">{{ __('Arrive ready.') }}</span>
                    </p>

                    <p class="mt-5 text-base leading-7 text-ink-muted">
                        {{ __('One account connects your profile to trusted employers, verified hosts, and a calmer arrival plan.') }}
                    </p>

                    <ul class="mt-8 space-y-4">
                        @foreach ([__('One profile for jobs and housing'), __('Verified hosts and employers'), __('Plan your arrival with confidence')] as $benefit)
                            <li class="flex items-center gap-3 text-sm font-medium text-ink">
                                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-panel text-brand-700 shadow-sm ring-1 ring-inset ring-brand-200">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="m4 10.5 4 4 8-9" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                                {{ $benefit }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="relative text-xs text-ink-muted">
                    {{ __('Your next move starts with one account.') }}
                </p>
            </aside>

            <div class="flex min-h-screen flex-col bg-canvas">
                <header class="flex items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 lg:hidden">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-black text-white shadow-lg shadow-brand-950/10">LR</span>
                        <span class="text-base font-semibold tracking-tight text-ink">LivWork</span>
                    </a>

                    <a href="{{ url('/') }}" class="ml-auto rounded-xl px-3 py-2 text-sm font-medium text-ink-muted transition hover:bg-panel-strong hover:text-ink">
                        {{ __('Back to home') }}
                    </a>
                </header>

                <main class="flex flex-1 items-center justify-center px-4 py-8 sm:px-6 lg:px-8">
                    <div class="w-full max-w-md">
                        @if ($heading || $subheading)
                            <div class="mb-6 space-y-2">
                                @if ($heading)
                                    <h1 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ $heading }}</h1>
                                @endif

                                @if ($subheading)
                                    <p class="text-sm leading-6 text-ink-muted">{{ $subheading }}</p>
                                @endif
                            </div>
                        @endif

                        <x-card padding="p-6 sm:p-8">
                            @if (session('status'))
                                <x-alert type="success" class="mb-5">{{ session('status') }}</x-alert>
                            @endif

                            {{ $slot }}
                        </x-card>

                        <p class="mt-6 text-center text-xs text-ink-muted lg:hidden">
                            {{ __('Your next move starts with one account.') }}
                        </p>
                    </div>
                </main>

                <footer class="px-4 py-5 text-center text-xs text-ink-muted sm:px-6 lg:px-8">
                    &copy; {{ date('Y') }} {{ config('app.name', 'LivWork') }}. {{ __('Jobs, housing, and a softer landing.') }}
                </footer>
            </div>
        </div>

    </body>
</html>
