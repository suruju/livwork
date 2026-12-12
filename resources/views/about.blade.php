<x-layouts.app :title="__('About LivWork')">
    <section class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-52 left-1/2 h-[32rem] w-[52rem] -translate-x-1/2 rounded-full bg-brand-100/70 blur-3xl"></div>
        </div>

        <div class="relative mx-auto w-full max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
            <div class="max-w-3xl">
                <x-badge variant="brand">{{ __('About LivWork') }}</x-badge>

                <h1 class="mt-5 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">
                    {{ __('Land your job. Find your room.') }}
                    <span class="text-brand-700">{{ __('Arrive ready.') }}</span>
                </h1>

                <p class="mt-5 text-base leading-7 text-ink-muted sm:text-lg">
                    {{ __('LivWork brings work and housing into one clear path for students moving abroad. Build a trusted profile, match with the right people, and plan your arrival with confidence.') }}
                </p>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <x-card :title="__('Find work')" tone="emerald" class="h-full">
                    <p class="text-sm leading-6 text-ink-muted">{{ __('Discover roles that fit your skills, schedule, and location. See why a role matches before you apply.') }}</p>
                    <x-slot:footer>
                        <x-button :href="route('jobs.index')" variant="secondary">{{ __('Browse jobs') }}</x-button>
                    </x-slot:footer>
                </x-card>

                <x-card :title="__('Find a room')" tone="sky" class="h-full">
                    <p class="text-sm leading-6 text-ink-muted">{{ __('Compare accommodation options from verified hosts, with clear details on cost, distance, and house rules.') }}</p>
                    <x-slot:footer>
                        <x-button :href="route('housing.index')" variant="secondary">{{ __('Browse housing') }}</x-button>
                    </x-slot:footer>
                </x-card>

                <x-card :title="__('Move with confidence')" tone="violet" class="h-full">
                    <p class="text-sm leading-6 text-ink-muted">{{ __('Keep applications, messages, and arrival planning in one place instead of juggling scattered tabs and chats.') }}</p>
                    <x-slot:footer>
                        @guest
                            <x-button :href="route('register')">{{ __('Create your account') }}</x-button>
                        @else
                            <x-button :href="route('home')">{{ __('Go to your dashboard') }}</x-button>
                        @endauth
                    </x-slot:footer>
                </x-card>
            </div>

            <div class="mt-12 rounded-2xl border border-brand-200/70 bg-brand-50 p-5 shadow-card sm:p-6">
                <x-stepper
                    :steps="[__('Create your profile'), __('Match with opportunities'), __('Connect and plan')]"
                    :current="2"
                />
            </div>

            @guest
                <div class="mt-12 flex flex-wrap gap-3">
                    <x-button :href="route('register', ['role' => 'student'])">{{ __('Join as a job seeker') }}</x-button>
                    <x-button :href="route('register', ['role' => 'employer'])" variant="secondary">{{ __('Join as an employer') }}</x-button>
                    <x-button :href="route('register', ['role' => 'host'])" variant="secondary">{{ __('Join as a shared residence') }}</x-button>
                </div>
            @endguest
        </div>
    </section>
</x-layouts.app>
