@php
    $vacancy ??= null;
    $requiredSkills = old('required_skills', $vacancy?->required_skills ?? []);
    $preferredSkills = old('preferred_skills', $vacancy?->preferred_skills ?? []);
    $requiredSkills = is_array($requiredSkills) ? implode(', ', $requiredSkills) : $requiredSkills;
    $preferredSkills = is_array($preferredSkills) ? implode(', ', $preferredSkills) : $preferredSkills;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf

    @if (($method ?? 'POST') !== 'POST')
        @method($method)
    @endif

    <x-card :title="__('Vacancy overview')" :description="__('Give students enough detail to decide whether this role fits their plans.')">
        <div class="space-y-5">
            <x-input name="title" :label="__('Job title')" :value="$vacancy?->title" required maxlength="140" placeholder="e.g. Campus retail assistant" />

            <x-textarea name="summary" :label="__('Short summary')" :value="$vacancy?->summary" :rows="2" maxlength="280" required :hint="__('One or two lines shown on the job board.')" placeholder="A clear, friendly summary of the role." />

            <x-textarea name="description" :label="__('Full description')" :value="$vacancy?->description" :rows="8" maxlength="8000" required placeholder="Describe the role, the team, and what a typical week looks like." />

            <x-input name="application_url" type="url" :label="__('External application link')" :value="$vacancy?->application_url" maxlength="255" :hint="__('Optional. Students can apply on your careers page while in-app applications are being built.')" placeholder="https://your-company.com/careers/role" />
        </div>
    </x-card>

    <x-card :title="__('Role details')" :description="__('Help students understand the shape of the job.')">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-select name="employment_type" :label="__('Employment type')" required>
                <option value="">{{ __('Select employment type') }}</option>
                @foreach ($employmentTypes as $value => $label)
                    <option value="{{ $value }}" @selected(old('employment_type', $vacancy?->employment_type?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-select name="workplace_type" :label="__('Workplace type')" required>
                <option value="">{{ __('Select workplace type') }}</option>
                @foreach ($workplaceTypes as $value => $label)
                    <option value="{{ $value }}" @selected(old('workplace_type', $vacancy?->workplace_type?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-city-autocomplete name="city" :label="__('City')" :value="$vacancy?->city" required maxlength="80" placeholder="e.g. Manchester" country-input="country" />

            <x-input name="country" :label="__('Country')" :value="$vacancy?->country" required maxlength="80" placeholder="e.g. United Kingdom" />

            <x-input name="start_date" type="date" :label="__('Start date')" :value="$vacancy?->start_date?->format('Y-m-d')" />

            <x-input name="application_deadline" type="date" :label="__('Application deadline')" :value="$vacancy?->application_deadline?->format('Y-m-d')" />

            <x-input name="positions_available" type="number" :label="__('Positions available')" :value="$vacancy?->positions_available ?? 1" required min="1" max="100" />

            <x-input name="hours_per_week" type="number" :label="__('Hours per week')" :value="$vacancy?->hours_per_week" min="1" max="80" placeholder="e.g. 20" />
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-4">
            <x-input name="salary_min" type="number" :label="__('Salary minimum')" :value="$vacancy?->salary_min" min="0" max="1000000" placeholder="e.g. 24000" />

            <x-input name="salary_max" type="number" :label="__('Salary maximum')" :value="$vacancy?->salary_max" min="0" max="1000000" placeholder="e.g. 28000" />

            <x-select name="salary_currency" :label="__('Currency')" required>
                @foreach ($currencies as $code => $symbol)
                    <option value="{{ $code }}" @selected(old('salary_currency', $vacancy?->salary_currency ?? 'GBP') === $code)>{{ $code }} ({{ $symbol }})</option>
                @endforeach
            </x-select>

            <x-select name="salary_period" :label="__('Salary period')" required>
                @foreach ($salaryPeriods as $value => $label)
                    <option value="{{ $value }}" @selected(old('salary_period', $vacancy?->salary_period?->value ?? 'year') === $value)>{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
    </x-card>

    <x-card :title="__('Responsibilities and requirements')" :description="__('Add detail that helps students picture the work and check their fit.')">
        <div class="space-y-5">
            <x-textarea name="responsibilities" :label="__('Responsibilities')" :value="$vacancy?->responsibilities" :rows="5" maxlength="8000" placeholder="List the main tasks, one per line if helpful." />

            <x-textarea name="requirements" :label="__('Requirements')" :value="$vacancy?->requirements" :rows="5" maxlength="8000" placeholder="Skills, experience, availability, or language requirements." />

            <x-textarea name="benefits" :label="__('Benefits')" :value="$vacancy?->benefits" :rows="4" maxlength="8000" placeholder="Flexible shifts, meals, training, visa support, or anything else that matters." />
        </div>
    </x-card>

    <x-card :title="__('Matching signals')" :description="__('These details will power student job matching in a later phase.')">
        <div class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="required_skills" :label="__('Required skills')" :value="$requiredSkills" maxlength="600" :hint="__('Separate skills with commas. Up to 12.')" placeholder="Customer service, Communication, Excel" />

                <x-input name="preferred_skills" :label="__('Preferred skills')" :value="$preferredSkills" maxlength="600" :hint="__('Optional. Separate skills with commas.')" placeholder="Driving licence, Spanish" />
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-select name="min_study_level" :label="__('Minimum study level')">
                    <option value="">{{ __('No minimum') }}</option>
                    @foreach ($studyLevels as $value => $label)
                        <option value="{{ $value }}" @selected(old('min_study_level', $vacancy?->min_study_level?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </x-select>

                <x-select name="experience_level" :label="__('Experience level')">
                    <option value="">{{ __('No preference') }}</option>
                    @foreach ($experienceLevels as $value => $label)
                        <option value="{{ $value }}" @selected(old('experience_level', $vacancy?->experience_level?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </x-select>
            </div>
        </div>
    </x-card>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <x-button :href="route('employer.vacancies.index')" variant="secondary">{{ __('Cancel') }}</x-button>
        <x-button type="submit">{{ $submitLabel }}</x-button>
    </div>
</form>
