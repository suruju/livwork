<x-layouts.app :title="__('Chat with admin')">
    <div class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">&larr;</span>
            {{ __('Back to dashboard') }}
        </a>

        <header class="mt-6">
            <p class="text-sm font-medium text-ink-muted">{{ __('Support') }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Chat with the admin team') }}</h1>
            <p class="mt-2 text-sm text-ink-muted">{{ __('Ask about your account, payments, or anything else you need help with.') }}</p>
        </header>

        <div class="mt-6">
            <x-admin-chat-thread
                :title="__('Conversation with admin')"
                :description="__('Your messages go to the admin team. Replies will appear here and trigger a bell notification.')"
                :messages="$messages"
                :action="route('messages.store')"
                :current-user-id="auth()->id()"
                :hint="__('The admin team gets a bell notification right away.')"
            >
                <x-slot:meta>
                    @if ($conversation?->last_message_at)
                        <x-badge variant="success">{{ __('Last message :time', ['time' => $conversation->last_message_at->diffForHumans()]) }}</x-badge>
                    @endif
                </x-slot:meta>
            </x-admin-chat-thread>
        </div>
    </div>
</x-layouts.app>
