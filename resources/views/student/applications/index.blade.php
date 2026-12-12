<x-layouts.app :title="__('My applications')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Student') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('My applications') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Track every role you apply to and see when an employer reviews or shortlists you.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('student.dashboard')" variant="secondary">{{ __('Dashboard') }}</x-button>
                <x-button :href="route('jobs.index')">{{ __('Browse jobs') }}</x-button>
            </div>
        </header>

        <div class="mt-8">
            @if ($applications->isEmpty())
                <x-empty-state :title="__('No applications yet')" :description="__('Find a role that fits your plans, then apply with your LivWork profile and generated resume.')">
                    <x-slot:action>
                        <x-button :href="route('jobs.index')">{{ __('Browse jobs') }}</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-table :headers="[__('Role'), __('Company'), __('Status'), __('Applied'), __('Actions')]">
                    @foreach ($applications as $application)
                        <tr>
                            <td class="px-4 py-4">
                                <div class="min-w-48">
                                    <a href="{{ route('student.applications.show', $application) }}" class="font-semibold text-ink transition hover:text-brand-700">{{ $application->vacancy->title }}</a>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $application->vacancy->city }}, {{ $application->vacancy->country }}</p>
                                </div>
                            </td>

                            <td class="px-4 py-4 text-ink-muted">
                                {{ $application->vacancy->company->name }}
                            </td>

                            <td class="px-4 py-4">
                                <x-badge :variant="$application->status->badgeVariant()">{{ $application->status->label() }}</x-badge>
                            </td>

                            <td class="px-4 py-4 text-ink-muted">
                                {{ $application->created_at->format('j M Y') }}
                            </td>

                            <td class="px-4 py-4">
                                <x-button :href="route('student.applications.show', $application)" variant="ghost">{{ __('View') }}</x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <div class="mt-4">
                    <x-pagination :paginator="$applications" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
