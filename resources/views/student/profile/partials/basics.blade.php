<x-card :title="__('Profile basics')" :description="__('This information powers your resume, job matching, and housing preferences.')">
    <form method="POST" action="{{ route('student.profile.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="space-y-5">
            <x-input
                name="headline"
                :label="__('Professional headline')"
                :value="$profile->headline"
                maxlength="120"
                :placeholder="__('e.g. Final-year computer science student')"
                :hint="__('Keep it short and specific. This appears at the top of your resume.')"
            />

            <x-textarea
                name="summary"
                :label="__('Professional summary')"
                :value="$profile->summary"
                :rows="5"
                maxlength="2000"
                :placeholder="__('What are you studying, what are you good at, and what kind of opportunity are you looking for?')"
                :hint="__('Aim for 80-150 words.')"
            />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="phone" :label="__('Phone number')" :value="$profile->phone" maxlength="30" placeholder="+44 7700 900000" />
            <x-input name="nationality" :label="__('Nationality')" :value="$profile->nationality" maxlength="80" />
            <x-city-autocomplete name="city" :label="__('Current city')" :value="$profile->city" maxlength="80" country-input="country" />
            <x-input name="country" :label="__('Current country')" :value="$profile->country" maxlength="80" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="arrival_date" type="date" :label="__('Arrival date')" :value="$profile->arrival_date?->format('Y-m-d')" />
            <x-city-autocomplete name="preferred_city" :label="__('Preferred city')" :value="$profile->preferred_city" maxlength="80" :hint="__('Where would you like to live and work?')" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-select name="study_level" :label="__('Study level')">
                <option value="">{{ __('Select study level') }}</option>
                @foreach ($studyLevels as $value => $label)
                    <option value="{{ $value }}" @selected(old('study_level', $profile->study_level?->value) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-input name="institution" :label="__('Institution')" :value="$profile->institution" maxlength="120" />
            <x-input name="field_of_study" :label="__('Field of study')" :value="$profile->field_of_study" maxlength="120" />
            <x-input name="graduation_date" type="date" :label="__('Graduation date')" :value="$profile->graduation_date?->format('Y-m-d')" />
        </div>

        <div class="space-y-4">
            <h3 class="text-sm font-semibold text-ink">{{ __('Expected salary') }}</h3>

            <div class="grid gap-5 sm:grid-cols-3">
                <x-input
                    name="expected_salary_min"
                    type="number"
                    min="0"
                    max="100000"
                    :label="__('Minimum monthly salary')"
                    :value="$profile->expected_salary_min"
                    :hint="__('Shown on your generated resume.')"
                />
                <x-input name="expected_salary_max" type="number" min="0" max="100000" :label="__('Maximum monthly salary')" :value="$profile->expected_salary_max" />
                <x-select name="expected_salary_currency" :label="__('Salary currency')">
                    @foreach ($currencies as $code => $symbol)
                        <option value="{{ $code }}" @selected(old('expected_salary_currency', $profile->expected_salary_currency ?: $profile->currency ?: 'GBP') === $code)>{{ $code }} ({{ $symbol }})</option>
                    @endforeach
                </x-select>
            </div>
        </div>

        <div class="space-y-4">
            <h3 class="text-sm font-semibold text-ink">{{ __('Housing budget') }}</h3>

            <div class="grid gap-5 sm:grid-cols-3">
                <x-input name="budget_min" type="number" min="0" max="100000" :label="__('Minimum monthly budget')" :value="$profile->budget_min" />
                <x-input name="budget_max" type="number" min="0" max="100000" :label="__('Maximum monthly budget')" :value="$profile->budget_max" />
                <x-select name="currency" :label="__('Currency')">
                    @foreach ($currencies as $code => $symbol)
                        <option value="{{ $code }}" @selected(old('currency', $profile->currency ?: 'GBP') === $code)>{{ $code }} ({{ $symbol }})</option>
                    @endforeach
                </x-select>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="linkedin_url" type="url" :label="__('LinkedIn URL')" :value="$profile->linkedin_url" placeholder="https://linkedin.com/in/you" />
            <x-input name="portfolio_url" type="url" :label="__('Portfolio URL')" :value="$profile->portfolio_url" placeholder="https://your-portfolio.com" />
        </div>

        <div class="flex justify-end border-t border-line/80 pt-5">
            <x-button type="submit">{{ __('Save profile') }}</x-button>
        </div>
    </form>
</x-card>
