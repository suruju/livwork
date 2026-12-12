<x-layouts.app :title="__('My profile')">
    <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <x-badge variant="brand">{{ __('Student profile') }}</x-badge>
                <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink sm:text-3xl">{{ __('Build a profile that gets you shortlisted.') }}</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-ink-muted">{{ __('Keep your profile current. It powers your resume PDF, job matching, and housing preferences.') }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button :href="route('student.dashboard')" variant="secondary">{{ __('Dashboard') }}</x-button>
                <x-button :href="route('student.resume.download')">{{ __('Download PDF') }}</x-button>
            </div>
        </header>

        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                @include('student.profile.partials.basics', [
                    'profile' => $profile,
                    'currencies' => $currencies,
                    'studyLevels' => $studyLevels,
                ])

                @include('student.profile.partials.experiences', ['profile' => $profile])
                @include('student.profile.partials.educations', ['profile' => $profile])
                @include('student.profile.partials.skills', ['profile' => $profile])
            </div>

            <aside class="space-y-6">
                <x-profile-completeness :score="$completeness['score']" :missing="$completeness['missing']" />

                <x-profile-photo-card
                    :profile="$profile"
                    :description="__('Students with a photo are more likely to be shortlisted.')"
                    store-route="student.profile.photo.store"
                    destroy-route="student.profile.photo.destroy"
                />
                @include('student.profile.partials.resume', ['profile' => $profile])

                <x-card :title="__('Profile tips')">
                    <ul class="space-y-3 text-sm leading-6 text-ink-muted">
                        <li>{{ __('Use a clear headline that names your field and level.') }}</li>
                        <li>{{ __('Quantify achievements where you can, such as hours, sales, or users.') }}</li>
                        <li>{{ __('Add skills that appear in the jobs you want.') }}</li>
                        <li>{{ __('Keep your preferred city and arrival date up to date.') }}</li>
                    </ul>
                </x-card>
            </aside>
        </div>
    </div>
</x-layouts.app>
