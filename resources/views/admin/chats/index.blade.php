<x-layouts.admin :title="__('Chats')" :heading="__('Chats')">
    <x-card>
        <x-slot:header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-ink">{{ __('User conversations') }}</h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ __('Messages sent to the admin team, grouped by user account. Filter by user category.') }}</p>
                </div>

                @if (auth()->user()?->canAccessAdminSegment('chat', 'manage'))
                    <x-button :href="route('admin.chats.create')" class="shrink-0">{{ __('Start new chat') }}</x-button>
                @endif
            </div>
        </x-slot:header>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.chats.index') }}"
                @class([
                    'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold transition',
                    'bg-brand-600 text-white shadow-sm' => $selectedCategory === null,
                    'border border-line bg-panel text-ink-muted hover:border-brand-200 hover:bg-brand-50 hover:text-brand-800' => $selectedCategory !== null,
                ])
                @if ($selectedCategory === null) aria-current="page" @endif
            >
                {{ __('All categories') }}
                <span @class([
                    'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                    'bg-white/20 text-white' => $selectedCategory === null,
                    'bg-panel-strong text-ink-muted' => $selectedCategory !== null,
                ])>{{ number_format($counts['all']) }}</span>
            </a>

            @foreach ($categories as $value => $label)
                <a
                    href="{{ route('admin.chats.index', ['category' => $value]) }}"
                    @class([
                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold transition',
                        'bg-brand-600 text-white shadow-sm' => $selectedCategory?->value === $value,
                        'border border-line bg-panel text-ink-muted hover:border-brand-200 hover:bg-brand-50 hover:text-brand-800' => $selectedCategory?->value !== $value,
                    ])
                    @if ($selectedCategory?->value === $value) aria-current="page" @endif
                >
                    {{ $label }}
                    <span @class([
                        'rounded-full px-1.5 py-0.5 text-[10px] font-bold',
                        'bg-white/20 text-white' => $selectedCategory?->value === $value,
                        'bg-panel-strong text-ink-muted' => $selectedCategory?->value !== $value,
                    ])>{{ number_format($counts[$value]) }}</span>
                </a>
            @endforeach
        </div>

        @if ($conversations->isEmpty())
            <div class="mt-5">
                <x-empty-state :title="__('No conversations found')" :description="__('When a user sends a message to the admin team, it will appear here. Try clearing the category filter if you expected more results.')">
                    @if ($selectedCategory !== null)
                        <x-slot:action>
                            <x-button :href="route('admin.chats.index')" variant="secondary">{{ __('Clear filter') }}</x-button>
                        </x-slot:action>
                    @endif
                </x-empty-state>
            </div>
        @else
            <div class="mt-5 space-y-3">
                @foreach ($conversations as $conversation)
                    @php
                        $user = $conversation->user;
                        $latestMessage = $conversation->latestMessage;
                        $unreadCount = (int) $conversation->unread_count;
                    @endphp

                    <a
                        href="{{ route('admin.chats.show', array_filter(['conversation' => $conversation, 'category' => $selectedCategory?->value])) }}"
                        class="block rounded-2xl border border-line bg-panel p-4 shadow-sm transition hover:border-brand-200 hover:bg-brand-50/30 sm:p-5"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-ink">{{ $user?->name ?? __('Deleted user') }}</p>
                                    @if ($user?->role)
                                        <x-badge variant="brand">{{ $user->role->registrationLabel() }}</x-badge>
                                    @endif
                                    @if ($unreadCount > 0)
                                        <x-badge variant="warning">
                                            {{ trans_choice(':count unread|:count unread', $unreadCount) }}
                                        </x-badge>
                                    @endif
                                </div>

                                <p class="mt-1 truncate text-xs text-ink-muted">{{ $user?->email }}</p>

                                @if ($latestMessage !== null)
                                    <p class="mt-2 line-clamp-2 text-sm text-ink-muted">
                                        <span class="font-medium text-ink">
                                            {{ $latestMessage->sender_id === $user?->id ? ($user?->name ?? __('User')) : __('Admin') }}:
                                        </span>
                                        {{ $latestMessage->body }}
                                    </p>
                                @else
                                    <p class="mt-2 text-sm text-ink-muted">{{ __('No messages yet.') }}</p>
                                @endif
                            </div>

                            <div class="flex shrink-0 items-center gap-2 text-xs text-ink-muted">
                                @if ($conversation->last_message_at)
                                    <time datetime="{{ $conversation->last_message_at->toIso8601String() }}">{{ $conversation->last_message_at->diffForHumans() }}</time>
                                @endif
                                <span aria-hidden="true">&rarr;</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-4">
                <x-pagination :paginator="$conversations" />
            </div>
        @endif
    </x-card>
</x-layouts.admin>
