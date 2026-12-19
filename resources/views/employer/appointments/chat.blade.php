<x-layouts.app :title="__('Interview chat')">
    <div class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('employer.vacancies.candidates.index', ['vacancy' => $payment->vacancy, 'tab' => 'scheduled']) }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">&larr;</span>
            {{ __('Back to scheduled candidates') }}
        </a>

        <header class="mt-6">
            <p class="text-sm font-medium text-ink-muted">{{ $vacancyTitle }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Interview chat with :name', ['name' => $otherPartyName]) }}</h1>
        </header>

        <div class="mt-6">
            <x-appointment-chat
                :payment="$payment"
                :messages="$messages"
                :action="route('employer.appointments.messages.store', $payment)"
                :current-user-id="auth()->id()"
                :other-party-name="$otherPartyName"
                :vacancy-title="$vacancyTitle"
            />
        </div>
    </div>
</x-layouts.app>
