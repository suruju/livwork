@props([
    'profile',
    'description',
    'storeRoute',
    'destroyRoute',
])

<x-card :title="__('Profile photo')" :description="$description">
    <div class="space-y-4">
        <div class="flex items-center gap-4">
            @if ($profile->avatar_url)
                <img src="{{ $profile->avatar_url }}" alt="{{ __('Profile photo') }}" class="h-20 w-20 rounded-2xl border border-line object-cover">
            @else
                <div class="grid h-20 w-20 place-items-center rounded-2xl border border-line bg-panel-strong text-2xl font-semibold text-brand-700">
                    {{ strtoupper(substr($profile->user->name, 0, 1)) }}
                </div>
            @endif

            <div class="min-w-0">
                <p class="text-sm font-medium text-ink">{{ $profile->user->name }}</p>
                <p class="mt-1 text-xs text-ink-muted">{{ __('JPG, PNG, or WebP. Max 5MB.') }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route($storeRoute) }}" enctype="multipart/form-data" class="space-y-3">
            @csrf

            <div class="space-y-2">
                <label for="profile-photo" class="block text-sm font-medium text-ink">{{ __('Upload photo') }}</label>
                <input
                    id="profile-photo"
                    name="photo"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    aria-invalid="{{ $errors->has('photo') ? 'true' : 'false' }}"
                    aria-describedby="{{ $errors->has('photo') ? 'profile-photo-error' : null }}"
                    class="block w-full cursor-pointer rounded-xl border border-line bg-panel px-3 py-2 text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-panel-strong file:px-3 file:py-2 file:text-sm file:font-medium file:text-ink focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                >
                @error('photo')
                    <p id="profile-photo-error" class="text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <x-button type="submit" variant="secondary" class="w-full">{{ __('Upload photo') }}</x-button>
        </form>

        @if ($profile->avatar_path)
            <form method="POST" action="{{ route($destroyRoute) }}">
                @csrf
                @method('DELETE')
                <x-button type="submit" variant="ghost" class="w-full text-rose-600 hover:text-rose-700">{{ __('Remove photo') }}</x-button>
            </form>
        @endif
    </div>
</x-card>
