<x-layouts.app :title="__('Post a vacancy')">
    <div class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Employer') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Post a vacancy') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Save the details as a draft first, then publish when you are ready for students to find it.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('employer.company.edit')" variant="secondary">{{ __('Company profile') }}</x-button>
                <x-button :href="route('employer.vacancies.index')" variant="secondary">{{ __('All vacancies') }}</x-button>
            </div>
        </header>

        <div class="mt-8">
            @include('employer.vacancies.partials.form', [
                'action' => route('employer.vacancies.store'),
                'method' => 'POST',
                'submitLabel' => __('Save draft'),
                'vacancy' => null,
            ])
        </div>
    </div>
</x-layouts.app>
