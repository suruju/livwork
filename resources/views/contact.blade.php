<x-layouts.app :title="__('Contact us')">
    <section class="relative overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-52 left-1/2 h-[32rem] w-[52rem] -translate-x-1/2 rounded-full bg-brand-100/70 blur-3xl"></div>
        </div>

        <div class="relative mx-auto grid w-full max-w-7xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-[0.85fr_1.15fr] lg:px-8 lg:py-24">
            <div>
                <x-badge variant="brand">{{ __('Contact') }}</x-badge>

                <h1 class="mt-5 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">{{ __('Talk to the LivWork team.') }}</h1>

                <p class="mt-5 max-w-xl text-base leading-7 text-ink-muted">
                    {{ __('Questions about your account, a vacancy, or a housing listing? Send us a message and we will get back to you by email.') }}
                </p>

                <div class="mt-8 rounded-2xl border border-line bg-panel p-5 shadow-card">
                    <p class="text-xs font-semibold tracking-[0.18em] text-ink-muted uppercase">{{ __('Email us directly') }}</p>
                    <a href="mailto:{{ config('livwork.contact.email') }}" class="mt-2 inline-block rounded-lg font-medium text-brand-700 transition hover:text-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        {{ config('livwork.contact.email') }}
                    </a>
                </div>
            </div>

            <x-card padding="p-6 sm:p-8" class="self-start">
                <form method="POST" action="{{ route('contact.store') }}" class="space-y-5">
                    @csrf

                    <x-input
                        name="name"
                        :label="__('Full name')"
                        autocomplete="name"
                        required
                    />

                    <x-input
                        name="email"
                        type="email"
                        :label="__('Email address')"
                        autocomplete="email"
                        required
                    />

                    <x-input
                        name="subject"
                        :label="__('Subject')"
                        :hint="__('Optional — tell us what your message is about.')"
                    />

                    <x-textarea
                        name="message"
                        :label="__('Message')"
                        :rows="6"
                        required
                    />

                    <x-button type="submit" class="w-full">{{ __('Send message') }}</x-button>
                </form>
            </x-card>
        </div>
    </section>
</x-layouts.app>
