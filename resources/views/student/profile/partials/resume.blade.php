<x-card :title="__('Resume')" :description="__('Download a resume generated from this profile, or keep an existing PDF on file.')">
    <div class="space-y-5">
        <x-button :href="route('student.resume.download')" variant="secondary" class="w-full">
            {{ __('Download generated PDF') }}
        </x-button>

        @if ($profile->resume_path)
            <div class="rounded-xl border border-line bg-panel-strong/40 p-3">
                <p class="truncate text-sm font-medium text-ink">{{ $profile->resume_original_name ?? __('Uploaded resume') }}</p>
                <div class="mt-3 flex gap-2">
                    <x-button :href="route('student.resume.uploaded')" variant="secondary" class="flex-1">{{ __('Open') }}</x-button>

                    <form method="POST" action="{{ route('student.resume.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="ghost" class="text-rose-600 hover:text-rose-700">{{ __('Remove') }}</x-button>
                    </form>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('student.resume.store') }}" enctype="multipart/form-data" class="space-y-3 border-t border-line/80 pt-5">
            @csrf

            <div class="space-y-2">
                <label for="profile-resume" class="block text-sm font-medium text-ink">{{ __('Upload existing resume') }}</label>
                <input
                    id="profile-resume"
                    name="resume"
                    type="file"
                    accept="application/pdf"
                    class="block w-full cursor-pointer rounded-xl border border-line bg-panel px-3 py-2 text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-panel-strong file:px-3 file:py-2 file:text-sm file:font-medium file:text-ink focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                >
                <p class="text-xs text-ink-muted">{{ __('PDF only. Max 5MB.') }}</p>
                @error('resume')
                    <p class="text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <x-button type="submit" variant="secondary" class="w-full">{{ __('Upload resume') }}</x-button>
        </form>
    </div>
</x-card>
