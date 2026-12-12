<x-layouts.app :title="__('Company profile')">
    <div class="mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Employer') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Tell students about your company.') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('This profile appears alongside your vacancies and helps students decide whether to apply.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('employer.dashboard')" variant="secondary">{{ __('Dashboard') }}</x-button>
                <x-button :href="route('employer.vacancies.index')" variant="secondary">{{ __('Vacancies') }}</x-button>
            </div>
        </header>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <x-card :title="__('Company details')" :description="__('Keep this current so every vacancy carries the right context.')">
                    <form method="POST" action="{{ route('employer.company.update') }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <x-input name="name" :label="__('Company name')" :value="$company->name" required maxlength="120" />

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="website" type="url" :label="__('Website')" :value="$company->website" maxlength="255" placeholder="https://your-company.com" />

                            <x-input name="industry" :label="__('Industry')" :value="$company->industry" maxlength="80" placeholder="e.g. Hospitality" />

                            <x-select name="company_size" :label="__('Company size')">
                                <option value="">{{ __('Select company size') }}</option>
                                @foreach ($companySizes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('company_size', $company->company_size) === $value)>{{ $label }}</option>
                                @endforeach
                            </x-select>

                            <x-city-autocomplete name="city" :label="__('City')" :value="$company->city" maxlength="80" placeholder="e.g. Manchester" country-input="country" />

                            <x-input name="country" :label="__('Country')" :value="$company->country" maxlength="80" placeholder="e.g. United Kingdom" />
                        </div>

                        <x-textarea name="description" :label="__('Company description')" :value="$company->description" :rows="7" maxlength="3000" placeholder="What does your company do, who works there, and why should international students consider joining?" />

                        <div class="flex justify-end">
                            <x-button type="submit">{{ __('Save company profile') }}</x-button>
                        </div>
                    </form>
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-card :title="__('Why this matters')">
                    <ul class="space-y-3 text-sm leading-6 text-ink-muted">
                        <li>{{ __('A clear company name and description builds trust before a student applies.') }}</li>
                        <li>{{ __('Location details help students picture the commute and daily life.') }}</li>
                        <li>{{ __('Industry and company size help set expectations about the team.') }}</li>
                    </ul>
                </x-card>

                <x-card :title="__('Next step')" :description="__('Your company profile is used on every published vacancy.')">
                    <x-button :href="route('employer.vacancies.create')" class="w-full">{{ __('Post a vacancy') }}</x-button>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
