<x-layouts.auth
    :title="__('Choose your account type')"
    :heading="__('How will you use LivWork?')"
    :subheading="__('Pick the category that fits you. You can always update your profile details later.')"
>
    <form method="POST" action="{{ route('onboarding.role.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        @foreach ($roleOptions as $role)
            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-line bg-panel p-4 transition hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/30">
                <input type="radio" name="role" value="{{ $role->value }}" class="mt-1 h-4 w-4 border-line text-brand-600 focus:ring-brand-500" @checked(old('role', \App\Enums\UserRole::Student->value) === $role->value) required>
                <span>
                    <span class="block text-sm font-semibold text-ink">{{ $role->registrationLabel() }}</span>
                    <span class="mt-1 block text-sm leading-6 text-ink-muted">
                        @if ($role === \App\Enums\UserRole::Student)
                            {{ __('Find jobs, build a profile, and apply with your generated resume.') }}
                        @elseif ($role === \App\Enums\UserRole::Employer)
                            {{ __('Post vacancies, review matched candidates, and manage applicants.') }}
                        @else
                            {{ __('List shared residences for students and respond to housing inquiries.') }}
                        @endif
                    </span>
                </span>
            </label>
        @endforeach

        @error('role')
            <p class="text-sm text-rose-600">{{ $message }}</p>
        @enderror

        <x-button type="submit" class="w-full">{{ __('Continue') }}</x-button>
    </form>
</x-layouts.auth>
