<x-layouts.admin :title="$user->name" :heading="__('Account details')">
    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-ink-muted transition hover:text-ink">
        <span aria-hidden="true">←</span>
        {{ __('Back to users') }}
    </a>

    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex items-start gap-4">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-100 text-lg font-black text-brand-700 ring-1 ring-inset ring-brand-200">
                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
            </span>

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-2xl font-semibold tracking-tight text-ink">{{ $user->name }}</h2>

                    @if ($user->isSuspended())
                        <x-badge variant="danger">{{ __('Suspended') }}</x-badge>
                    @else
                        <x-badge variant="success">{{ __('Active') }}</x-badge>
                    @endif
                </div>

                <p class="mt-1 text-sm text-ink-muted">{{ $user->email }}</p>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <x-badge variant="brand">{{ $user->role?->registrationLabel() ?? __('Member') }}</x-badge>

                    @if ($user->role === \App\Enums\UserRole::Host)
                        @if ($user->isVerifiedHost())
                            <x-badge variant="success">{{ __('Verified shared residence') }}</x-badge>
                        @else
                            <x-badge variant="warning">{{ __('Unverified shared residence') }}</x-badge>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        @if (! $user->isAdmin() && auth()->user()?->canAccessAdminSegment('chat', 'manage'))
            <form method="POST" action="{{ route('admin.chats.start', $user) }}">
                @csrf
                <x-button type="submit" variant="secondary">{{ __('Message user') }}</x-button>
            </form>
        @endif
    </header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card :title="__('Account overview')" :description="__('Core account metadata and access state.')">
                <dl class="grid gap-3 sm:grid-cols-2">
                    <x-detail-item :label="__('Email')" tone="sky">
                        <x-slot:icon>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
                        </x-slot:icon>
                        <span class="break-all">{{ $user->email }}</span>
                    </x-detail-item>

                    <x-detail-item :label="__('Email verified')" tone="sky">
                        <x-slot:icon>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                        </x-slot:icon>
                        {{ $user->email_verified_at?->format('j M Y, H:i') ?? __('Not verified') }}
                    </x-detail-item>

                    <x-detail-item :label="__('Joined')" tone="sky">
                        <x-slot:icon>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" /></svg>
                        </x-slot:icon>
                        {{ $user->created_at->format('j M Y, H:i') }}
                    </x-detail-item>

                    <x-detail-item :label="__('Last updated')" tone="sky">
                        <x-slot:icon>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                        </x-slot:icon>
                        {{ $user->updated_at->format('j M Y, H:i') }}
                    </x-detail-item>
                </dl>
            </x-card>

            @if ($user->isStudent())
                <x-card :title="__('Job seeker profile')" :description="__('Profile summary and activity counts.')">
                    @if ($user->studentProfile === null)
                        <x-empty-state :title="__('No student profile yet')" :description="__('This account has not completed a job seeker profile.')" />
                    @else
                        @php $profile = $user->studentProfile; @endphp

                        <dl class="grid gap-3 sm:grid-cols-2">
                            <x-detail-item :label="__('Headline')" tone="violet">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
                                </x-slot:icon>
                                {{ $profile->headline ?: __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Location')" tone="violet">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                </x-slot:icon>
                                {{ collect([$profile->city, $profile->country])->filter()->join(', ') ?: __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Study level')" tone="violet">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 9.75 12 5.25l7.5 4.5L12 14.25 4.5 9.75ZM4.5 9.75v4.5L12 18.75l7.5-4.5v-4.5M12 14.25v4.5" /></svg>
                                </x-slot:icon>
                                {{ $profile->study_level?->label() ?? __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Arrival date')" tone="violet">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" /></svg>
                                </x-slot:icon>
                                {{ $profile->arrival_date?->format('j M Y') ?? __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Expected salary')" tone="violet">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                                </x-slot:icon>
                                @if ($profile->expected_salary_min === null && $profile->expected_salary_max === null)
                                    {{ __('Not provided') }}
                                @else
                                    {{ number_format((int) ($profile->expected_salary_min ?? $profile->expected_salary_max)) }}
                                    @if ($profile->expected_salary_max !== null && $profile->expected_salary_max !== $profile->expected_salary_min)
                                        – {{ number_format((int) $profile->expected_salary_max) }}
                                    @endif
                                    {{ $profile->expected_salary_currency }}
                                @endif
                            </x-detail-item>

                            <x-detail-item :label="__('Activity')" tone="violet">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 20v-6M12 20V6M18 20v-9" /></svg>
                                </x-slot:icon>
                                <span class="flex flex-wrap gap-2">
                                    <x-badge variant="neutral">{{ __('Applications: :count', ['count' => number_format($profile->applications_count)]) }}</x-badge>
                                    <x-badge variant="neutral">{{ __('Housing inquiries: :count', ['count' => number_format($profile->housing_inquiries_count)]) }}</x-badge>
                                </span>
                            </x-detail-item>
                        </dl>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($profile->resume_path)
                                <x-badge variant="success">{{ __('Resume uploaded') }}</x-badge>
                            @else
                                <x-badge variant="neutral">{{ __('No resume uploaded') }}</x-badge>
                            @endif

                            @if ($profile->avatar_path)
                                <x-badge variant="success">{{ __('Photo uploaded') }}</x-badge>
                            @else
                                <x-badge variant="neutral">{{ __('No profile photo') }}</x-badge>
                            @endif
                        </div>
                    @endif
                </x-card>
            @elseif ($user->isEmployer())
                <x-card :title="__('Employer company')" :description="__('Company details and hiring activity.')">
                    @if ($user->company === null)
                        <x-empty-state :title="__('No company profile yet')" :description="__('This employer has not completed a company profile.')" />
                    @else
                        @php $company = $user->company; @endphp

                        <dl class="grid gap-3 sm:grid-cols-2">
                            <x-detail-item :label="__('Company')" tone="emerald">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 21h16M6 21V5a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v16M9 8h1.5M9 11.5h1.5M9 15h1.5M13.5 8H15M13.5 11.5H15M13.5 15H15M10 21v-3h4v3" /></svg>
                                </x-slot:icon>
                                {{ $company->name }}
                            </x-detail-item>

                            <x-detail-item :label="__('Industry')" tone="emerald">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" /></svg>
                                </x-slot:icon>
                                {{ $company->industry ?: __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Company size')" tone="emerald">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" /></svg>
                                </x-slot:icon>
                                {{ $company->company_size ? config('livwork.company_sizes.'.$company->company_size, $company->company_size) : __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Location')" tone="emerald">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                </x-slot:icon>
                                {{ collect([$company->city, $company->country])->filter()->join(', ') ?: __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Website')" tone="emerald">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" /></svg>
                                </x-slot:icon>
                                @if ($company->website)
                                    <a href="{{ $company->website }}" target="_blank" rel="noreferrer" class="break-all text-brand-700 hover:text-brand-800">{{ $company->website }}</a>
                                @else
                                    {{ __('Not provided') }}
                                @endif
                            </x-detail-item>

                            <x-detail-item :label="__('Activity')" tone="emerald">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 20v-6M12 20V6M18 20v-9" /></svg>
                                </x-slot:icon>
                                <span class="flex flex-wrap gap-2">
                                    <x-badge variant="neutral">{{ __('Vacancies: :count', ['count' => number_format($company->vacancies_count)]) }}</x-badge>
                                    <x-badge variant="neutral">{{ __('Applications: :count', ['count' => number_format($company->applications_count)]) }}</x-badge>
                                    <x-badge variant="neutral">{{ __('Unlocks: :count', ['count' => number_format($company->vacancy_unlocks_count)]) }}</x-badge>
                                </span>
                            </x-detail-item>
                        </dl>

                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach (\App\Enums\VacancyStatus::cases() as $status)
                                <x-badge :variant="$status->badgeVariant()">{{ $status->label() }}: {{ number_format((int) ($vacancyCounts[$status->value] ?? 0)) }}</x-badge>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            @elseif ($user->hasRole(\App\Enums\UserRole::Host))
                <x-card :title="__('Shared residence profile')" :description="__('Host profile details and housing activity.')">
                    @if ($user->hostProfile === null)
                        <x-empty-state :title="__('No host profile yet')" :description="__('This shared residence account has not completed a host profile.')" />
                    @else
                        @php $profile = $user->hostProfile; @endphp

                        <dl class="grid gap-3 sm:grid-cols-2">
                            <x-detail-item :label="__('Phone')" tone="amber">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
                                </x-slot:icon>
                                {{ $profile->phone ?: __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Location')" tone="amber">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                                </x-slot:icon>
                                {{ collect([$profile->city, $profile->country])->filter()->join(', ') ?: __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Languages')" tone="amber">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 21l5.25-11.25L21 21m-9-3h7.5M3 5.621a48.474 48.474 0 0 1 6-.371m0 0c1.12 0 2.233.038 3.334.114M9 5.25V3m3.334 2.364C11.176 10.658 7.69 15.08 3 17.502m9.334-12.138c.896.061 1.785.147 2.666.257m-4.589 8.495a18.023 18.023 0 0 1-3.827-5.802" /></svg>
                                </x-slot:icon>
                                {{ filled($profile->languages) ? implode(', ', $profile->languages) : __('Not provided') }}
                            </x-detail-item>

                            <x-detail-item :label="__('Activity')" tone="amber">
                                <x-slot:icon>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 20v-6M12 20V6M18 20v-9" /></svg>
                                </x-slot:icon>
                                <span class="flex flex-wrap gap-2">
                                    <x-badge variant="neutral">{{ __('Properties: :count', ['count' => number_format($profile->properties_count)]) }}</x-badge>
                                    <x-badge variant="neutral">{{ __('Housing inquiries: :count', ['count' => number_format($profile->housing_inquiries_count)]) }}</x-badge>
                                </span>
                            </x-detail-item>
                        </dl>

                        @if ($profile->bio)
                            <div class="mt-5 rounded-xl border border-line bg-panel-strong/40 p-4">
                                <p class="flex items-center gap-2.5 text-xs font-semibold text-ink-muted">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-100" aria-hidden="true">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                                    </span>
                                    <span>{{ __('Bio') }}</span>
                                </p>
                                <p class="mt-2.5 whitespace-pre-line text-sm leading-6 text-ink">{{ $profile->bio }}</p>
                            </div>
                        @endif
                    @endif
                </x-card>
            @else
                <x-card :title="__('Administrator account')" :description="__('Administrator accounts are protected from suspension and shared-residence controls.')">
                    <x-alert type="info">
                        {{ __('This account can access the admin console. Role changes and administrator deletion are not available in this phase.') }}
                    </x-alert>
                </x-card>
            @endif
        </div>

        <aside class="space-y-6">
            <x-card :title="__('Account status')" :description="__('Suspension blocks login and authenticated access until restored.')">
                @if ($user->isAdmin())
                    <x-alert type="info">
                        {{ __('Administrator accounts cannot be suspended.') }}
                    </x-alert>
                @elseif ($user->isSuspended())
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-ink-muted">{{ __('Status') }}</span>
                            <x-badge variant="danger">{{ __('Suspended') }}</x-badge>
                        </div>

                        <div class="rounded-xl border border-line bg-panel-strong/40 p-4">
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Suspended on') }}</p>
                            <p class="mt-1 text-sm text-ink">{{ $user->suspended_at?->format('j M Y, H:i') }}</p>

                            @if ($user->suspension_reason)
                                <p class="mt-3 text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Reason') }}</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-ink">{{ $user->suspension_reason }}</p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.users.restore', $user) }}">
                            @csrf
                            @method('PATCH')
                            <x-button type="submit" class="w-full">{{ __('Restore account') }}</x-button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <x-textarea name="reason" :label="__('Reason')" :hint="__('Required. This is shown to admins only.')" rows="4" required />

                        <x-button type="submit" variant="danger" class="w-full">{{ __('Suspend account') }}</x-button>
                    </form>
                @endif
            </x-card>

            @if ($user->hasRole(\App\Enums\UserRole::Host))
                <x-card :title="__('Shared residence access')" :description="__('Verification controls access to host tools and listing management.')">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-sm text-ink-muted">{{ __('Verification') }}</span>
                            @if ($user->isVerifiedHost())
                                <x-badge variant="success">{{ __('Verified') }}</x-badge>
                            @else
                                <x-badge variant="warning">{{ __('Unverified') }}</x-badge>
                            @endif
                        </div>

                        @if ($user->isVerifiedHost())
                            <form method="POST" action="{{ route('admin.users.host.unverify', $user) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" variant="secondary" class="w-full">{{ __('Remove verification') }}</x-button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.users.host.verify', $user) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" class="w-full">{{ __('Verify shared residence') }}</x-button>
                            </form>
                        @endif
                    </div>
                </x-card>
            @endif

            <x-card :title="__('Privacy')">
                <p class="text-sm leading-6 text-ink-muted">{{ __('Admins can review account summaries here. Private resumes and uploaded documents remain accessible only through the application workflow.') }}</p>
            </x-card>
        </aside>
    </div>
</x-layouts.admin>
