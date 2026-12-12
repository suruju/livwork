<footer id="site-footer" {{ $attributes->merge(['class' => 'border-t border-line/80 bg-panel']) }}>
    <div class="mx-auto w-full max-w-7xl px-4 pt-12 sm:px-6 lg:px-8">
        <div class="grid gap-10 pb-10 sm:grid-cols-2 lg:grid-cols-6">
            <div class="sm:col-span-2 lg:col-span-1">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-black text-white shadow-lg shadow-brand-950/10">LR</span>
                    <span class="text-base font-semibold tracking-tight text-ink">LivWork</span>
                </a>

                <p class="mt-4 max-w-xs text-sm leading-6 text-ink-muted">
                    {{ __('Built for international students. Jobs, housing, and a softer landing.') }}
                </p>
            </div>

            <nav aria-label="{{ __('Footer navigation') }}" class="contents">
                @foreach ([
                    [
                        __('Job Seeker'),
                        [
                            [__('Browse jobs'), route('jobs.index')],
                            [__('Find housing'), route('housing.index')],
                            [__('Create job seeker account'), route('register', ['role' => 'student'])],
                            [__('Log in'), route('login')],
                        ],
                    ],
                    [
                        __('Employers'),
                        [
                            [__('Create employer account'), route('register', ['role' => 'employer'])],
                            [__('Log in'), route('login')],
                        ],
                    ],
                    [
                        __('Shared Residence'),
                        [
                            [__('Browse housing'), route('housing.index')],
                            [__('List your property'), route('register', ['role' => 'host'])],
                            [__('Log in'), route('login')],
                        ],
                    ],
                    [
                        __('About Us'),
                        [
                            [__('About LivWork'), route('about')],
                            [__('How it works'), url('/#how-it-works')],
                            [__('Home'), url('/')],
                        ],
                    ],
                    [
                        __('Contact'),
                        [
                            [__('Contact us'), route('contact')],
                            [config('livwork.contact.email'), 'mailto:'.config('livwork.contact.email')],
                        ],
                    ],
                ] as [$heading, $links])
                    <div>
                        <h2 class="text-xs font-semibold tracking-[0.18em] text-ink uppercase">{{ $heading }}</h2>

                        <ul class="mt-4 space-y-2.5">
                            @foreach ($links as [$label, $href])
                                <li>
                                    <a href="{{ $href }}" class="rounded-lg text-sm text-ink-muted transition hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                                        {{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>
        </div>
    </div>

    <div class="border-t border-line/80 bg-panel-strong/40">
        <div class="mx-auto flex w-full max-w-7xl flex-col gap-2 px-4 py-5 text-sm text-ink-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>&copy; {{ date('Y') }} {{ config('app.name', 'LivWork') }}. {{ __('All rights reserved.') }}</p>
            <p>{{ __('Jobs, housing, and a softer landing.') }}</p>
        </div>
    </div>
</footer>
