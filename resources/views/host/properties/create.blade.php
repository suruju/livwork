<x-layouts.app :title="__('Add property')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="brand">{{ __('Host') }}</x-badge>
                    <x-badge>{{ __('New listing') }}</x-badge>
                </div>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Add a property') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Save the room as a draft first, add photos, then submit it for review when everything is ready.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('host.properties.index')" variant="secondary">{{ __('Manage listings') }}</x-button>
                <x-button :href="route('host.dashboard')" variant="secondary">{{ __('Host dashboard') }}</x-button>
            </div>
        </header>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @include('host.properties.partials.form', [
                    'action' => route('host.properties.store'),
                    'method' => 'POST',
                    'submitLabel' => __('Save draft'),
                ])
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Before you submit for review')">
                    <ul class="space-y-3 text-sm leading-6 text-ink-muted">
                        <li>{{ __('Add accurate rent, deposit, and bills details.') }}</li>
                        <li>{{ __('Set an availability date you can keep.') }}</li>
                        <li>{{ __('Upload clear photos of the room and shared spaces.') }}</li>
                        <li>{{ __('Complete your host profile so students know who you are.') }}</li>
                    </ul>
                </x-card>

                <x-card :title="__('What students look for')">
                    <div class="flex flex-wrap gap-2">
                        <x-badge variant="brand">{{ __('Clear total cost') }}</x-badge>
                        <x-badge>{{ __('Transport links') }}</x-badge>
                        <x-badge>{{ __('House rules') }}</x-badge>
                        <x-badge>{{ __('Real photos') }}</x-badge>
                        <x-badge>{{ __('Minimum stay') }}</x-badge>
                    </div>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
