<x-layouts.admin :title="__('Start a chat')" :heading="__('Start a chat')">
    <a href="{{ route('admin.chats.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
        <span aria-hidden="true">&larr;</span>
        {{ __('Back to chats') }}
    </a>

    <x-card :title="__('Find a user')" :description="__('Search by name or email, then start or open a conversation with that account.')">
        <form method="GET" action="{{ route('admin.chats.create') }}" class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
            <x-input name="search" :label="__('Search')" :value="$search" :placeholder="__('Name or email')" />

            <div class="flex gap-2">
                <x-button type="submit">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4.5h16l-6.3 8v5.2L10.3 20v-7.5L4 4.5Z" /></svg>
                    {{ __('Search users') }}
                </x-button>
                <x-button :href="route('admin.chats.create')" variant="secondary">{{ __('Reset') }}</x-button>
            </div>
        </form>
    </x-card>

    <x-card :title="__('Choose a user')" :description="__('Only job seekers, employers, and shared residences can chat with the admin team.')">
        @if ($users->isEmpty())
            <x-empty-state :title="__('No users found')" :description="__('Try a different name or email, or clear the search to see all users.')">
                @if ($search !== '')
                    <x-slot:action>
                        <x-button :href="route('admin.chats.create')" variant="secondary">{{ __('Clear search') }}</x-button>
                    </x-slot:action>
                @endif
            </x-empty-state>
        @else
            <div class="space-y-3">
                @foreach ($users as $user)
                    @php
                        $initials = collect(explode(' ', trim($user->name)))
                            ->filter()
                            ->take(2)
                            ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
                            ->join('');
                        $conversation = $conversations->get($user->id);
                    @endphp

                    <article class="rounded-2xl border border-line bg-panel p-4 shadow-sm sm:p-5">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 ring-1 ring-inset ring-brand-200" aria-hidden="true">
                                    {{ $initials ?: '?' }}
                                </span>

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-semibold text-ink">{{ $user->name }}</p>
                                        <x-badge variant="brand">{{ $user->role?->registrationLabel() ?? __('Member') }}</x-badge>
                                        @if ($conversation !== null)
                                            <x-badge variant="success">{{ __('Conversation started') }}</x-badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 truncate text-xs text-ink-muted">{{ $user->email }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                <x-button :href="route('admin.users.show', $user)" variant="ghost">{{ __('View account') }}</x-button>

                                @if ($conversation !== null)
                                    <x-button :href="route('admin.chats.show', $conversation)" variant="secondary">{{ __('Open chat') }}</x-button>
                                @else
                                    <form method="POST" action="{{ route('admin.chats.start', $user) }}">
                                        @csrf
                                        <x-button type="submit">{{ __('Start chat') }}</x-button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-4">
                <x-pagination :paginator="$users" />
            </div>
        @endif
    </x-card>
</x-layouts.admin>
