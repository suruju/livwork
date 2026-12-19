<x-layouts.admin :title="__('Chat with :name', ['name' => $conversation->user?->name ?? __('user')])" :heading="__('Chat')">
    @php
        $user = $conversation->user;
        $initials = collect(explode(' ', trim((string) $user?->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
            ->join('');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.chats.index', array_filter(['category' => $selectedCategory?->value])) }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
            <span aria-hidden="true">&larr;</span>
            {{ __('Back to chats') }}
        </a>

        @if ($user)
            <x-button :href="route('admin.users.show', $user)" variant="secondary">{{ __('View user account') }}</x-button>
        @endif
    </div>

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-4">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg font-black text-brand-700 ring-1 ring-inset ring-brand-200">
                {{ $initials ?: '?' }}
            </span>

            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink">{{ $user?->name ?? __('Deleted user') }}</h2>
                <p class="mt-1 text-sm text-ink-muted">{{ $user?->email }}</p>
                @if ($user?->role)
                    <div class="mt-2">
                        <x-badge variant="brand">{{ $user->role->registrationLabel() }}</x-badge>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <x-admin-chat-thread
        :title="__('Conversation with :name', ['name' => $user?->name ?? __('user')])"
        :description="__('Reply to this user. Your message appears in their chat with the admin team.')"
        :messages="$messages"
        :action="route('admin.chats.messages.store', array_filter(['conversation' => $conversation, 'category' => $selectedCategory?->value]))"
        :current-user-id="auth()->id()"
        :hint="__('The user gets a bell notification right away.')"
        :can-reply="auth()->user()->canAccessAdminSegment('chat', 'manage')"
    >
        <x-slot:meta>
            @if ($conversation->user_last_read_at)
                <span class="text-xs text-ink-muted">{{ __('User last opened :time', ['time' => $conversation->user_last_read_at->diffForHumans()]) }}</span>
            @endif
            @if ($conversation->last_message_at)
                <span class="text-xs text-ink-muted">{{ __('Last message :time', ['time' => $conversation->last_message_at->diffForHumans()]) }}</span>
            @endif
        </x-slot:meta>
    </x-admin-chat-thread>
</x-layouts.admin>
