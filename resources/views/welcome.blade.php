<x-layouts.app :title="__('Find work and housing abroad')">
    <div class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-52 left-1/2 h-[32rem] w-[52rem] -translate-x-1/2 rounded-full bg-brand-100/70 blur-3xl"></div>
            <div class="absolute -bottom-32 right-0 h-80 w-80 translate-x-1/3 rounded-full bg-emerald-100/60 blur-3xl"></div>
        </div>

        <section class="relative mx-auto grid w-full max-w-7xl gap-12 px-4 py-16 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:px-8 lg:py-24">
            <div>
                <x-badge variant="brand">{{ __('For international students') }}</x-badge>

                <h1 class="mt-5 max-w-2xl text-4xl font-semibold tracking-tight text-ink sm:text-5xl lg:text-6xl">
                    {{ __('Land your job. Find your room.') }}
                    <span class="text-brand-700">{{ __('Arrive ready.') }}</span>
                </h1>

                <p class="mt-5 max-w-xl text-base leading-7 text-ink-muted sm:text-lg">
                    {{ __('LivWork brings work and housing into one clear path for students moving abroad. Build a trusted profile, match with the right people, and plan your arrival with confidence.') }}
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    @guest
                        <x-button :href="route('register')">{{ __('Create your account') }}</x-button>
                        <x-button :href="route('login')" variant="secondary">{{ __('Log in') }}</x-button>
                    @else
                        <x-button :href="route('home')">{{ __('Go to your dashboard') }}</x-button>
                    @endauth
                </div>

                <div class="mt-10 grid max-w-xl gap-3 text-sm sm:grid-cols-3">
                    @foreach ([
                        [__('One profile'), __('Jobs and housing'), 'M10 3.5 4.5 6.5v7L10 16.5l5.5-3v-7L10 3.5Z', 'border-emerald-200/70 bg-emerald-50', 'bg-emerald-100 text-emerald-700 ring-emerald-200'],
                        [__('Smart match'), __('Skills and plans'), 'M10 3.5v13M3.5 10h13M5.3 5.3l9.4 9.4M14.7 5.3l-9.4 9.4', 'border-sky-200/70 bg-sky-50', 'bg-sky-100 text-sky-700 ring-sky-200'],
                        [__('Verified hosts'), __('Safer arrivals'), 'M10 3.5 5 5.8v4.1c0 3 2.2 5.3 5 6.6 2.8-1.3 5-3.6 5-6.6V5.8L10 3.5Z', 'border-violet-200/70 bg-violet-50', 'bg-violet-100 text-violet-700 ring-violet-200'],
                    ] as [$label, $description, $path, $cardTone, $iconTone])
                        <div class="rounded-2xl border px-4 py-4 shadow-sm {{ $cardTone }}">
                            <span class="grid h-8 w-8 place-items-center rounded-xl p-1.5 ring-1 ring-inset {{ $iconTone }}">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <path d="{{ $path }}" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                            <p class="mt-3 font-semibold text-ink">{{ $label }}</p>
                            <p class="mt-1 text-xs text-ink-muted">{{ $description }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-lg lg:max-w-none">
                <div aria-hidden="true" class="absolute -inset-4 rounded-[2rem] bg-brand-200/30 blur-2xl"></div>

                <figure class="relative overflow-hidden rounded-[2rem] border border-line bg-panel shadow-card">
                    <img
                        src="{{ asset('images/landing/students-on-campus.jpg') }}"
                        alt="{{ __('Students collaborating around a table on campus') }}"
                        width="1600"
                        height="1067"
                        class="aspect-[4/5] w-full object-cover sm:aspect-[5/4] lg:aspect-[4/5]"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                    >

                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/90 via-slate-950/35 to-transparent p-5 sm:p-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-200">{{ __('One profile, two moves') }}</p>
                        <p class="mt-2 max-w-xs text-xl font-semibold leading-tight text-white">{{ __('Jobs and housing in one calm place.') }}</p>

                        <div class="mt-4 flex flex-wrap gap-2">
                            <span class="inline-flex rounded-full bg-white/15 px-2.5 py-1 text-xs font-medium text-white ring-1 ring-inset ring-white/20 backdrop-blur">{{ __('Skills matched') }}</span>
                            <span class="inline-flex rounded-full bg-white/15 px-2.5 py-1 text-xs font-medium text-white ring-1 ring-inset ring-white/20 backdrop-blur">{{ __('Verified hosts') }}</span>
                        </div>
                    </div>
                </figure>

                <figure class="absolute -bottom-8 -left-4 hidden w-40 overflow-hidden rounded-2xl border-4 border-panel shadow-popover sm:block lg:-left-8 lg:w-48">
                    <img
                        src="{{ asset('images/landing/shared-home.jpg') }}"
                        alt="{{ __('A bright, modern shared living room') }}"
                        width="1200"
                        height="800"
                        class="aspect-[4/3] w-full object-cover"
                        loading="lazy"
                        decoding="async"
                    >
                </figure>

                <div class="absolute -right-4 top-6 hidden rounded-2xl border border-line bg-panel/95 p-3 shadow-popover backdrop-blur lg:block">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Matched role') }}</p>
                    <p class="mt-1 text-sm font-semibold text-ink">{{ __('Product assistant') }}</p>
                    <div class="mt-2 flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span class="text-xs text-ink-muted">{{ __('92% fit') }}</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <section id="how-it-works" class="border-t border-line/80 bg-panel/50">
        <div class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-700">{{ __('How it works') }}</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('A calmer way to start somewhere new.') }}</h2>
                <p class="mt-3 text-sm leading-6 text-ink-muted">{{ __('Create one profile, get matched to roles and rooms, then connect with the people who can help you land well.') }}</p>
            </div>

            <div class="mt-8 grid gap-6 lg:grid-cols-[0.95fr_1.05fr] lg:items-stretch">
                <figure class="relative min-h-64 overflow-hidden rounded-3xl border border-line bg-panel shadow-card">
                    <img
                        src="{{ asset('images/landing/co-working.jpg') }}"
                        alt="{{ __('People working together in a bright co-working space') }}"
                        width="1400"
                        height="935"
                        class="h-full w-full object-cover"
                        loading="lazy"
                        decoding="async"
                    >

                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/85 via-slate-950/25 to-transparent p-5 sm:p-6">
                        <p class="text-sm font-semibold text-white">{{ __('From first profile to first week.') }}</p>
                        <p class="mt-1 text-xs text-white/80">{{ __('One calm path for work, housing, and arrival.') }}</p>
                    </div>
                </figure>

                <div class="flex flex-col justify-center rounded-2xl border border-brand-200/70 bg-brand-50 p-5 shadow-card sm:p-6">
                    <x-stepper
                        :steps="[__('Create your profile'), __('Match with opportunities'), __('Connect and plan')]"
                        :current="2"
                    />
                </div>
            </div>

            <div class="mt-10 grid gap-6 md:grid-cols-3">
                <x-card :title="__('Find work')" tone="emerald" class="h-full">
                    <p class="text-sm leading-6 text-ink-muted">{{ __('Discover roles that fit your skills, schedule, and location. See why a role matches before you apply.') }}</p>
                </x-card>

                <x-card :title="__('Find a room')" tone="sky" class="h-full">
                    <p class="text-sm leading-6 text-ink-muted">{{ __('Compare accommodation options from verified hosts, with clear details on cost, distance, and house rules.') }}</p>
                </x-card>

                <x-card :title="__('Move with confidence')" tone="violet" class="h-full">
                    <p class="text-sm leading-6 text-ink-muted">{{ __('Keep applications, messages, and arrival planning in one place instead of juggling scattered tabs and chats.') }}</p>
                </x-card>
            </div>
        </div>
    </section>

    <section class="mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-3xl border border-brand-200 bg-gradient-to-br from-brand-50 via-panel to-emerald-50 px-6 py-10 shadow-card sm:px-10 lg:flex lg:items-center lg:justify-between lg:gap-10">
            <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-16 h-48 w-48 rounded-full bg-brand-200/50 blur-3xl"></div>
            <div class="relative max-w-2xl">
                <h2 class="text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Your landing plan starts with one account.') }}</h2>
                <p class="mt-3 text-sm leading-6 text-ink-muted">{{ __('Build your profile, browse trusted opportunities, and keep every next step in one calm workspace.') }}</p>
            </div>
            <div class="relative mt-6 flex flex-wrap gap-3 lg:mt-0 lg:shrink-0">
                @guest
                    <x-button :href="route('register')">{{ __('Get started') }}</x-button>
                    <x-button :href="route('jobs.index')" variant="secondary">{{ __('Browse jobs') }}</x-button>
                @else
                    <x-button :href="route('home')">{{ __('Go to your dashboard') }}</x-button>
                @endauth
            </div>
        </div>
    </section>
</x-layouts.app>
