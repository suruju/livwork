@props([
    'payment',
    'messages',
    'action',
    'currentUserId',
    'otherPartyName',
    'vacancyTitle',
])

<x-card :title="__('Interview chat')" :description="__('Send messages to :name about the interview for :vacancy.', ['name' => $otherPartyName, 'vacancy' => $vacancyTitle])">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-ink-muted">{{ trans_choice(':count message|:count messages', $messages->count()) }}</p>
        @if ($payment->scheduled_for)
            <x-badge variant="success">{{ __('Interview') }} &middot; {{ $payment->scheduled_for->format('j M Y, H:i') }}</x-badge>
        @endif
    </div>

    <div class="mt-4 space-y-3">
        @forelse ($messages as $message)
            @php $mine = $message->sender_id === $currentUserId; @endphp
            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-[85%] rounded-2xl px-4 py-3 {{ $mine ? 'bg-brand-700 text-white' : 'border border-line bg-panel-strong/50 text-ink' }}">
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

    <form method="POST" action="{{ $action }}" class="mt-6 space-y-3 border-t border-line pt-5">
        @csrf
        <label for="appointment-chat-body" class="block text-sm font-medium text-ink">{{ __('New message') }}</label>
        <textarea
            id="appointment-chat-body"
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
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-ink-muted">{{ __('The other person gets a bell notification right away.') }}</p>
            <x-button type="submit">{{ __('Send message') }}</x-button>
        </div>
    </form>
</x-card>
