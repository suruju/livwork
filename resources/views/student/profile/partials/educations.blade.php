<x-card :title="__('Education')" :description="__('Add your current studies and previous qualifications.')">
    <div class="space-y-5">
        @forelse ($profile->educations as $education)
            <div class="rounded-xl border border-line bg-panel-strong/40 p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p class="font-semibold text-ink">{{ $education->degree }}</p>
                        <p class="mt-1 text-sm text-ink-muted">{{ $education->institution }}@if ($education->field_of_study) · {{ $education->field_of_study }}@endif</p>
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ $education->start_date->format('M Y') }} –
                            {{ $education->is_current ? __('Present') : $education->end_date?->format('M Y') }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('student.educations.destroy', $education) }}">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="ghost" class="text-rose-600 hover:text-rose-700">{{ __('Delete') }}</x-button>
                    </form>
                </div>

                @if ($education->description)
                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-ink-muted">{{ $education->description }}</p>
                @endif

                <details class="mt-4 rounded-xl border border-line/80 bg-panel">
                    <summary class="cursor-pointer px-3 py-2 text-sm font-medium text-ink-muted transition hover:text-ink">{{ __('Edit education') }}</summary>

                    <form method="POST" action="{{ route('student.educations.update', $education) }}" class="space-y-4 border-t border-line/80 p-3">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-input :id="'education-institution-'.$education->id" name="institution" :label="__('Institution')" :value="$education->institution" required maxlength="120" />
                            <x-input :id="'education-degree-'.$education->id" name="degree" :label="__('Degree or qualification')" :value="$education->degree" required maxlength="120" />
                            <x-input :id="'education-field-'.$education->id" name="field_of_study" :label="__('Field of study')" :value="$education->field_of_study" maxlength="120" />
                            <x-input :id="'education-location-'.$education->id" name="location" :label="__('Location')" :value="$education->location" maxlength="120" />
                            <div class="flex items-end pb-2.5">
                                <label for="education-current-{{ $education->id }}" class="inline-flex items-center gap-2 text-sm text-ink-muted">
                                    <input id="education-current-{{ $education->id }}" name="is_current" type="checkbox" value="1" class="h-4 w-4 rounded border-line bg-panel accent-brand-600" @checked(old('is_current', $education->is_current))>
                                    {{ __('I am currently studying here') }}
                                </label>
                            </div>
                            <x-input :id="'education-start-'.$education->id" name="start_date" type="date" :label="__('Start date')" :value="$education->start_date->format('Y-m-d')" required />
                            <x-input :id="'education-end-'.$education->id" name="end_date" type="date" :label="__('End date')" :value="$education->end_date?->format('Y-m-d')" />
                        </div>

                        <x-textarea :id="'education-description-'.$education->id" name="description" :label="__('Description')" :value="$education->description" :rows="4" maxlength="2000" />

                        <div class="flex justify-end">
                            <x-button type="submit">{{ __('Save education') }}</x-button>
                        </div>
                    </form>
                </details>
            </div>
        @empty
            <x-empty-state :title="__('No education yet')" :description="__('Add your current course or highest qualification.')" />
        @endforelse

        <details class="rounded-xl border border-dashed border-line bg-panel-strong/30">
            <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-brand-700">{{ __('Add education') }}</summary>

            <form method="POST" action="{{ route('student.educations.store') }}" class="space-y-4 border-t border-line/80 p-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input id="new-education-institution" name="institution" :label="__('Institution')" required maxlength="120" />
                    <x-input id="new-education-degree" name="degree" :label="__('Degree or qualification')" required maxlength="120" />
                    <x-input id="new-education-field" name="field_of_study" :label="__('Field of study')" maxlength="120" />
                    <x-input id="new-education-location" name="location" :label="__('Location')" maxlength="120" />
                    <div class="flex items-end pb-2.5">
                        <label for="new-education-current" class="inline-flex items-center gap-2 text-sm text-ink-muted">
                            <input id="new-education-current" name="is_current" type="checkbox" value="1" class="h-4 w-4 rounded border-line bg-panel accent-brand-600">
                            {{ __('I am currently studying here') }}
                        </label>
                    </div>
                    <x-input id="new-education-start" name="start_date" type="date" :label="__('Start date')" required />
                    <x-input id="new-education-end" name="end_date" type="date" :label="__('End date')" />
                </div>

                <x-textarea id="new-education-description" name="description" :label="__('Description')" :rows="4" maxlength="2000" />

                <div class="flex justify-end">
                    <x-button type="submit">{{ __('Add education') }}</x-button>
                </div>
            </form>
        </details>
    </div>
</x-card>
