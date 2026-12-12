<x-card :title="__('Skills')" :description="__('Add at least three skills. These are used for job matching and your resume.')">
    <div class="space-y-5">
        @if ($profile->skills->isNotEmpty())
            <ul class="space-y-2">
                @foreach ($profile->skills as $skill)
                    <li class="flex flex-col gap-2 rounded-xl border border-line bg-panel-strong/40 p-3 sm:flex-row sm:items-center">
                        <form method="POST" action="{{ route('student.skills.update', $skill) }}" class="flex flex-1 gap-2">
                            @csrf
                            @method('PUT')
                            <label for="skill-name-{{ $skill->id }}" class="sr-only">{{ __('Skill name') }}</label>
                            <input
                                id="skill-name-{{ $skill->id }}"
                                name="name"
                                type="text"
                                value="{{ old('name', $skill->name) }}"
                                maxlength="60"
                                required
                                class="min-w-0 flex-1 rounded-xl border border-line bg-panel px-3 py-2 text-sm text-ink outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
                            >
                            <x-button type="submit" variant="secondary">{{ __('Save') }}</x-button>
                        </form>

                        <form method="POST" action="{{ route('student.skills.destroy', $skill) }}">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="ghost" class="text-rose-600 hover:text-rose-700">{{ __('Remove') }}</x-button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @else
            <x-empty-state :title="__('No skills yet')" :description="__('Start with tools, languages, and strengths you would mention in an interview.')" />
        @endif

        @error('name')
            <p class="text-sm text-rose-600">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('student.skills.store') }}" class="flex flex-col gap-2 sm:flex-row">
            @csrf
            <label for="new-skill-name" class="sr-only">{{ __('Skill name') }}</label>
            <input
                id="new-skill-name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                maxlength="60"
                required
                placeholder="{{ __('e.g. Customer service') }}"
                class="min-w-0 flex-1 rounded-xl border border-line bg-panel px-3.5 py-2.5 text-sm text-ink outline-none transition placeholder:text-ink-muted/50 focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
            >
            <x-button type="submit">{{ __('Add skill') }}</x-button>
        </form>
    </div>
</x-card>
