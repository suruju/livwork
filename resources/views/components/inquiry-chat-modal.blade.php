<x-card :title="__('Conversation')" :description="__('Send messages and keep the full inquiry chat in one place.')">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-muted">
            {{ trans_choice(':count message|:count messages', $messages->count()) }}
        </p>
        <button
            type="button"
            x-data
            x-on:click="$dispatch('open-inquiry-chat')"
            class="inline-flex items-center gap-2 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8m-8 4h5m8-2a9 9 0 10-4.2 7.6L21 21l-1.1-3.8A8.96 8.96 0 0021 12z" />
            </svg>
            {{ __('Open chat') }}
        </button>
    </div>

    @if ($messages->isNotEmpty())
        <div class="mt-4 space-y-3">
            @foreach ($messages->take(-3) as $message)
                @php $mine = $message->sender_id === $currentUserId; @endphp
                <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[85%] rounded-2xl px-4 py-3 text-sm {{ $mine ? 'bg-brand-700 text-white' : 'border border-line bg-panel-strong/50 text-ink' }}">
                        <p class="text-[11px] font-semibold {{ $mine ? 'text-white/80' : 'text-ink-muted' }}">{{ $mine ? __('You') : ($message->sender?->name ?? __('User')) }}</p>
                        <p class="mt-1 whitespace-pre-line leading-6">{{ \Illuminate\Support\Str::limit($message->body, 180) }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="mt-4 text-sm leading-6 text-ink-muted">{{ __('No messages yet. Start the conversation.') }}</p>
    @endif
</x-card>

<div
    x-data="{ open: @js($open) }"
    x-on:open-inquiry-chat.window="open = true"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[80]"
    aria-labelledby="inquiry-chat-title"
    role="dialog"
    aria-modal="true"
>
    <div class="absolute inset-0 bg-ink/40" x-on:click="open = false"></div>

    <div class="absolute inset-0 flex items-end justify-center p-4 sm:items-center">
        <div class="flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl border border-line bg-panel shadow-2xl" x-on:click.stop>
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-700">{{ __('Housing inquiry chat') }}</p>
                    <h2 id="inquiry-chat-title" class="mt-1 truncate text-lg font-semibold text-ink">{{ $title }}</h2>
                    <p class="mt-1 text-sm text-ink-muted">{{ $subtitle }}</p>
                </div>
                <button type="button" x-on:click="open = false" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-line bg-panel-strong/40 text-ink-muted transition hover:bg-panel-strong hover:text-ink" aria-label="{{ __('Close chat') }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 space-y-3 overflow-y-auto bg-surface/40 px-5 py-4" x-ref="thread" x-init="$nextTick(() => { $refs.thread.scrollTop = $refs.thread.scrollHeight })">
                @forelse ($messages as $message)
                    @php $mine = $message->sender_id === $currentUserId; @endphp
                    <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[85%] rounded-2xl px-4 py-3 {{ $mine ? 'bg-brand-700 text-white' : 'border border-line bg-white text-ink shadow-sm' }}">
                            <div class="flex items-center gap-2 text-[11px] font-semibold {{ $mine ? 'text-white/80' : 'text-ink-muted' }}">
                                <span>{{ $mine ? __('You') : ($message->sender?->name ?? __('User')) }}</span>
                                <span aria-hidden="true">&middot;</span>
                                <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->format('j M Y, H:i') }}</time>
                            </div>
                            <p class="mt-2 whitespace-pre-line text-sm leading-6">{{ $message->body }}</p>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-line bg-panel px-4 py-8 text-center">
                        <p class="text-sm font-medium text-ink">{{ __('No messages yet') }}</p>
                        <p class="mt-1 text-sm text-ink-muted">{{ __('Send the first message to start the conversation.') }}</p>
                    </div>
                @endforelse
            </div>

            <div class="border-t border-line bg-panel px-5 py-4">
                <form method="POST" action="{{ $action }}" class="space-y-3">
                    @csrf
                    <label for="inquiry-chat-body" class="block text-sm font-medium text-ink">{{ __('New message') }}</label>
                    <textarea
                        id="inquiry-chat-body"
                        name="body"
                        rows="3"
                        required
                        maxlength="5000"
                        class="block w-full rounded-xl border-line bg-white px-3 py-2.5 text-sm text-ink shadow-sm placeholder:text-ink-muted/70 focus:border-brand-500 focus:ring-brand-500"
                        placeholder="{{ __('Write a message...') }}"
                    >{{ old('body') }}</textarea>
                    @error('body')
                        <p class="text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs text-ink-muted">{{ __('The other person gets a bell notification right away.') }}</p>
                        <x-button type="submit">{{ __('Send message') }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
