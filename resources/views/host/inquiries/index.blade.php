<x-layouts.app :title="__('Housing inquiries')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand">{{ __('Host') }}</x-badge>
                    <x-badge variant="success">{{ __('Verified') }}</x-badge>
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Housing inquiries') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Review students interested in your rooms, reply to their questions, and keep every inquiry moving.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('host.dashboard')" variant="secondary">{{ __('Host dashboard') }}</x-button>
                <x-button :href="route('host.properties.index')" variant="secondary">{{ __('Manage listings') }}</x-button>
            </div>
        </header>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('Total inquiries') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $totalCount }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('Pending') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $pendingCount }}</p>
                <p class="mt-3 text-xs text-ink-muted">{{ __('Waiting for your first review.') }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('In review') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $reviewingCount }}</p>
                <p class="mt-3 text-xs text-ink-muted">{{ __('Students you are still considering.') }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm text-ink-muted">{{ __('Accepted') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-ink">{{ $acceptedCount }}</p>
                <p class="mt-3 text-xs text-ink-muted">{{ __('Students you have said yes to.') }}</p>
            </x-card>
        </div>

        <div class="mt-6">
            @if ($inquiries->isEmpty())
                <x-empty-state :title="__('No inquiries yet')" :description="__('When students ask about your published rooms, their messages and profile details will appear here.')">
                    <x-slot:action>
                        <x-button :href="route('host.properties.index')" variant="secondary">{{ __('Review listings') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-table :headers="[__('Student'), __('Home'), __('Status'), __('Move-in'), __('Received'), __('Actions')]">
                    @foreach ($inquiries as $inquiry)
                        <tr>
                            <td class="px-4 py-4">
                                <div class="min-w-44">
                                    <a href="{{ route('host.inquiries.show', $inquiry) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $inquiry->studentProfile->user->name }}</a>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $inquiry->studentProfile->headline ?: __('Student') }}</p>
                                </div>
                            </td>

                            <td class="px-4 py-4">
                                <div class="min-w-44">
                                    <p class="font-medium text-ink">{{ $inquiry->property->title }}</p>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $inquiry->property->city }}, {{ $inquiry->property->country }}</p>
                                </div>
                            </td>

                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-2">
                                    <x-badge :variant="$inquiry->status->badgeVariant()">{{ $inquiry->status->label() }}</x-badge>
                                    @if (in_array($inquiry->property_id.'-'.$inquiry->student_profile_id, $reservedInquiryKeys, true))
                                        <x-badge variant="danger">{{ __('Reserved') }}</x-badge>
                                    @endif
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $inquiry->move_in_date->format('j M Y') }}</td>

                            <td class="whitespace-nowrap px-4 py-4 text-ink-muted">{{ $inquiry->created_at->format('j M Y') }}</td>

                            <td class="px-4 py-4">
                                <x-button :href="route('host.inquiries.show', $inquiry)" variant="ghost">{{ __('Review') }}</x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$inquiries" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
