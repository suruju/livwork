<x-card :title="__('Work experience')" :description="__('Add part-time jobs, internships, volunteering, or placements.')">
    <div class="space-y-5">
        @forelse ($profile->experiences as $experience)
            <div class="rounded-xl border border-line bg-panel-strong/40 p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="font-semibold text-ink">{{ $experience->title }}</p>
                        <p class="mt-1 text-sm text-ink-muted">{{ $experience->company }}@if ($experience->location) · {{ $experience->location }}@endif</p>
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ $experience->start_date->format('M Y') }} –
                            {{ $experience->is_current ? __('Present') : $experience->end_date?->format('M Y') }}
                        </p>
                    </div>

                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('student.experiences.destroy', $experience) }}">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="ghost" class="text-rose-600 hover:text-rose-700">{{ __('Delete') }}</x-button>
                        </form>
                    </div>
                </div>

                @if ($experience->description)
                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-ink-muted">{{ $experience->description }}</p>
                @endif

                <details class="mt-4 rounded-xl border border-line/80 bg-panel">
                    <summary class="cursor-pointer px-3 py-2 text-sm font-medium text-ink-muted transition hover:text-ink">{{ __('Edit experience') }}</summary>

                    <form method="POST" action="{{ route('student.experiences.update', $experience) }}" class="space-y-4 border-t border-line/80 p-3">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-input :id="'experience-title-'.$experience->id" name="title" :label="__('Job title')" :value="$experience->title" required maxlength="120" />
                            <x-input :id="'experience-company-'.$experience->id" name="company" :label="__('Company')" :value="$experience->company" required maxlength="120" />
                            <x-input :id="'experience-location-'.$experience->id" name="location" :label="__('Location')" :value="$experience->location" maxlength="120" />
                            <div class="flex items-end pb-2.5">
                                <label for="experience-current-{{ $experience->id }}" class="inline-flex items-center gap-2 text-sm text-ink-muted">
                                    <input id="experience-current-{{ $experience->id }}" name="is_current" type="checkbox" value="1" class="h-4 w-4 rounded border-line bg-panel accent-brand-600" @checked(old('is_current', $experience->is_current))>
                                    {{ __('I currently work here') }}
                                </label>
                            </div>
                            <x-input :id="'experience-start-'.$experience->id" name="start_date" type="date" :label="__('Start date')" :value="$experience->start_date->format('Y-m-d')" required />
                            <x-input :id="'experience-end-'.$experience->id" name="end_date" type="date" :label="__('End date')" :value="$experience->end_date?->format('Y-m-d')" />
                        </div>

                        <x-textarea :id="'experience-description-'.$experience->id" name="description" :label="__('Description')" :value="$experience->description" :rows="4" maxlength="2000" />

                        <div class="flex justify-end">
                            <x-button type="submit">{{ __('Save experience') }}</x-button>
                        </div>
                    </form>
                </details>
            </div>
        @empty
            <x-empty-state :title="__('No experience yet')" :description="__('Internships, part-time jobs, and volunteering all count.')" />
        @endforelse

        <details class="rounded-xl border border-dashed border-line bg-panel-strong/30">
            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-brand-700">{{ __('Add work experience') }}</summary>

            <form method="POST" action="{{ route('student.experiences.store') }}" class="space-y-4 border-t border-line/80 p-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input id="new-experience-title" name="title" :label="__('Job title')" required maxlength="120" />
                    <x-input id="new-experience-company" name="company" :label="__('Company')" required maxlength="120" />
                    <x-input id="new-experience-location" name="location" :label="__('Location')" maxlength="120" />
                    <div class="flex items-end pb-2.5">
                        <label for="new-experience-current" class="inline-flex items-center gap-2 text-sm text-ink-muted">
                            <input id="new-experience-current" name="is_current" type="checkbox" value="1" class="h-4 w-4 rounded border-line bg-panel accent-brand-600">
                            {{ __('I currently work here') }}
                        </label>
                    </div>
                    <x-input id="new-experience-start" name="start_date" type="date" :label="__('Start date')" required />
                    <x-input id="new-experience-end" name="end_date" type="date" :label="__('End date')" />
                </div>

                <x-textarea id="new-experience-description" name="description" :label="__('Description')" :rows="4" maxlength="2000" />

                <div class="flex justify-end">
                    <x-button type="submit">{{ __('Add experience') }}</x-button>
                </div>
            </form>
        </details>
    </div>
</x-card>
