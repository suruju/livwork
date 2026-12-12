@props([
    'notifications',
    'unreadCount',
])

<div x-data="{ open: false }" {{ $attributes->merge(['class' => 'relative']) }}>
    <button
        type="button"
        class="relative grid h-10 w-10 place-items-center rounded-xl border border-line bg-panel text-ink-muted shadow-sm transition hover:border-brand-200 hover:bg-panel-strong/60 hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
        x-on:click="open = !open"
        x-bind:aria-expanded="open.toString()"
        aria-label="{{ $unreadCount > 0 ? trans_choice(':count unread notification|:count unread notifications', $unreadCount) : __('Notifications') }}"
    >
        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <path d="M10 3.2a4.3 4.3 0 0 0-4.3 4.3v2.6c0 .5-.2 1-.5 1.4L3.6 13.6a.8.8 0 0 0 .6 1.3h11.6a.8.8 0 0 0 .6-1.3l-1.6-2.1c-.3-.4-.5-.9-.5-1.4V7.5A4.3 4.3 0 0 0 10 3.2Z" stroke-linejoin="round" />
            <path d="M8.3 17a1.8 1.8 0 0 0 3.4 0" stroke-linecap="round" />
        </svg>

        @if ($unreadCount > 0)
            <span class="absolute -top-1.5 -right-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[11px] leading-none font-bold text-white ring-2 ring-panel" aria-hidden="true">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition
        x-on:click.outside="open = false"
        class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-line bg-panel shadow-popover"
        aria-label="{{ __('Notifications') }}"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line bg-panel-strong/40 px-4 py-3">
            <p class="text-sm font-semibold text-ink">{{ __('Notifications') }}</p>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}">
                    @csrf
                    <button type="submit" class="rounded-lg text-xs font-medium text-brand-700 transition hover:text-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        {{ __('Mark all as read') }}
                    </button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="px-4 py-8 text-center">
                <svg class="mx-auto h-8 w-8 text-ink-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                    <path d="M10 3.2a4.3 4.3 0 0 0-4.3 4.3v2.6c0 .5-.2 1-.5 1.4L3.6 13.6a.8.8 0 0 0 .6 1.3h11.6a.8.8 0 0 0 .6-1.3l-1.6-2.1c-.3-.4-.5-.9-.5-1.4V7.5A4.3 4.3 0 0 0 10 3.2Z" stroke-linejoin="round" />
                    <path d="M8.3 17a1.8 1.8 0 0 0 3.4 0" stroke-linecap="round" />
                </svg>
                <p class="mt-3 text-sm font-medium text-ink">{{ __('No unread notifications') }}</p>
                <p class="mt-1 text-xs leading-5 text-ink-muted">{{ __('Updates about your appointments and account activity will appear here.') }}</p>
            </div>
        @else
            <ul class="max-h-96 divide-y divide-line/70 overflow-y-auto">
                @foreach ($notifications as $headerNotification)
                    <li>
                        <form method="POST" action="{{ route('notifications.read', $headerNotification['id']) }}">
                            @csrf
                            <button type="submit" class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-inset">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-rose-500" aria-hidden="true"></span>
                                <span class="min-w-0">
                                    <span class="block text-sm leading-5 text-ink">{{ $headerNotification['message'] }}</span>
                                    <span class="mt-0.5 block text-xs text-ink-muted">{{ $headerNotification['createdAt']?->diffForHumans() }}</span>
                                </span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>

            @if ($unreadCount > $notifications->count())
                <p class="border-t border-line bg-panel-strong/40 px-4 py-2.5 text-center text-xs text-ink-muted">
                    {{ trans_choice('+1 more unread notification|+ :count more unread notifications', $unreadCount - $notifications->count(), ['count' => $unreadCount - $notifications->count()]) }}
                </p>
            @endif
        @endif
    </div>
</div>
