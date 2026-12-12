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
    </header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card :title="__('Account overview')" :description="__('Core account metadata and access state.')">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Email') }}</dt>
                        <dd class="mt-1 break-all text-sm text-ink">{{ $user->email }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Email verified') }}</dt>
                        <dd class="mt-1 text-sm text-ink">{{ $user->email_verified_at?->format('j M Y, H:i') ?? __('Not verified') }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Joined') }}</dt>
                        <dd class="mt-1 text-sm text-ink">{{ $user->created_at->format('j M Y, H:i') }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Last updated') }}</dt>
                        <dd class="mt-1 text-sm text-ink">{{ $user->updated_at->format('j M Y, H:i') }}</dd>
                    </div>
                </dl>
            </x-card>

            @if ($user->isStudent())
                <x-card :title="__('Job seeker profile')" :description="__('Profile summary and activity counts.')">
                    @if ($user->studentProfile === null)
                        <x-empty-state :title="__('No student profile yet')" :description="__('This account has not completed a job seeker profile.')" />
                    @else
                        @php $profile = $user->studentProfile; @endphp

                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Headline') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $profile->headline ?: __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Location') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ collect([$profile->city, $profile->country])->filter()->join(', ') ?: __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Study level') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $profile->study_level?->label() ?? __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Arrival date') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $profile->arrival_date?->format('j M Y') ?? __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Expected salary') }}</dt>
                                <dd class="mt-1 text-sm text-ink">
                                    @if ($profile->expected_salary_min === null && $profile->expected_salary_max === null)
                                        {{ __('Not provided') }}
                                    @else
                                        {{ number_format((int) ($profile->expected_salary_min ?? $profile->expected_salary_max)) }}
                                        @if ($profile->expected_salary_max !== null && $profile->expected_salary_max !== $profile->expected_salary_min)
                                            – {{ number_format((int) $profile->expected_salary_max) }}
                                        @endif
                                        {{ $profile->expected_salary_currency }}
                                    @endif
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Activity') }}</dt>
                                <dd class="mt-1 flex flex-wrap gap-2 text-sm text-ink">
                                    <span>{{ __('Applications: :count', ['count' => number_format($profile->applications_count)]) }}</span>
                                    <span>{{ __('Housing inquiries: :count', ['count' => number_format($profile->housing_inquiries_count)]) }}</span>
                                </dd>
                            </div>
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

                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Company') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $company->name }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Industry') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $company->industry ?: __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Company size') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $company->company_size ? config('livwork.company_sizes.'.$company->company_size, $company->company_size) : __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Location') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ collect([$company->city, $company->country])->filter()->join(', ') ?: __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Website') }}</dt>
                                <dd class="mt-1 break-all text-sm text-ink">
                                    @if ($company->website)
                                        <a href="{{ $company->website }}" target="_blank" rel="noreferrer" class="text-brand-700 hover:text-brand-800">{{ $company->website }}</a>
                                    @else
                                        {{ __('Not provided') }}
                                    @endif
                                </dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Activity') }}</dt>
                                <dd class="mt-1 flex flex-wrap gap-2 text-sm text-ink">
                                    <span>{{ __('Vacancies: :count', ['count' => number_format($company->vacancies_count)]) }}</span>
                                    <span>{{ __('Applications: :count', ['count' => number_format($company->applications_count)]) }}</span>
                                    <span>{{ __('Unlocks: :count', ['count' => number_format($company->vacancy_unlocks_count)]) }}</span>
                                </dd>
                            </div>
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

                        <dl class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Phone') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ $profile->phone ?: __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Location') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ collect([$profile->city, $profile->country])->filter()->join(', ') ?: __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Languages') }}</dt>
                                <dd class="mt-1 text-sm text-ink">{{ filled($profile->languages) ? implode(', ', $profile->languages) : __('Not provided') }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Activity') }}</dt>
                                <dd class="mt-1 flex flex-wrap gap-2 text-sm text-ink">
                                    <span>{{ __('Properties: :count', ['count' => number_format($profile->properties_count)]) }}</span>
                                    <span>{{ __('Housing inquiries: :count', ['count' => number_format($profile->housing_inquiries_count)]) }}</span>
                                </dd>
                            </div>
                        </dl>

                        @if ($profile->bio)
                            <div class="mt-5 rounded-xl border border-line bg-panel-strong/40 p-4">
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-ink-muted">{{ __('Bio') }}</p>
                                <p class="mt-2 whitespace-pre-line text-sm leading-6 text-ink">{{ $profile->bio }}</p>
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
