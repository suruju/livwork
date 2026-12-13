<x-layouts.admin :title="__('Staff Manage')" :heading="__('Staff Manage')">
    @if ($canManage)
        <x-card :title="__('Create staff user')" :description="__('Staff accounts sign in to the admin console with only their role segments. The account is verified immediately.')">
            <form method="POST" action="{{ route('admin.role-management.staff.store') }}" class="space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="name" :label="__('Name')" required maxlength="120" />
                    <x-input name="email" type="email" :label="__('Email')" required maxlength="255" />
                    <x-input name="password" type="password" :label="__('Password')" autocomplete="new-password" :hint="__('At least 12 characters with upper and lower case letters, a number, and a symbol.')" required />
                    <x-input name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" required />
                </div>

                <x-select name="staff_role_id" :label="__('Staff role')" :hint="$isSuperAdmin ? __('Full access creates a super administrator.') : __('Choose the role this user should have.')" required>
                    @if ($isSuperAdmin)
                        <option value="">{{ __('Full access (super admin)') }}</option>
                    @endif
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((string) old('staff_role_id') === (string) $role->id)>{{ $role->name }}</option>
                    @endforeach
                </x-select>

                <x-button type="submit">{{ __('Create staff user') }}</x-button>
            </form>
        </x-card>
    @endif

    <x-card :title="__('Staff users')" :description="__('Admin accounts and the staff role assigned to each.')">
        <div class="space-y-4">
            @forelse ($staffUsers as $staffUser)
                <article class="flex flex-col gap-3 rounded-2xl border border-line bg-panel-strong/40 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-ink">{{ $staffUser->name }}</p>
                            @if ($staffUser->isSuperAdmin())
                                <x-badge variant="warning">{{ __('Full access (super admin)') }}</x-badge>
                            @elseif ($staffUser->staffRole)
                                <x-badge variant="brand">{{ $staffUser->staffRole->name }}</x-badge>
                            @endif
                            @if ($staffUser->isSuspended())
                                <x-badge variant="danger">{{ __('Suspended') }}</x-badge>
                            @endif
                        </div>
                        <p class="mt-1 truncate text-sm text-ink-muted">{{ $staffUser->email }} · {{ __('Joined :date', ['date' => $staffUser->created_at->format('j M Y')]) }}</p>
                    </div>

                    @if ($canManage && ! $staffUser->is(auth()->user()))
                        <div class="flex flex-wrap items-center gap-2">
                            <form method="POST" action="{{ route('admin.role-management.staff.role', $staffUser) }}" class="flex items-end gap-2">
                                @csrf
                                @method('PATCH')
                                <x-select name="staff_role_id" :label="__('Role')">
                                    @if ($isSuperAdmin)
                                        <option value="" @selected($staffUser->staff_role_id === null)>{{ __('Full access (super admin)') }}</option>
                                    @endif
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}" @selected($staffUser->staff_role_id === $role->id)>{{ $role->name }}</option>
                                    @endforeach
                                </x-select>
                                <x-button type="submit" variant="secondary">{{ __('Update role') }}</x-button>
                            </form>

                            @if ($staffUser->isSuspended())
                                <form method="POST" action="{{ route('admin.role-management.staff.restore', $staffUser) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="secondary">{{ __('Restore') }}</x-button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.role-management.staff.suspend', $staffUser) }}" onsubmit="return confirm(@js(__('Suspend this staff user?')))">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="danger">{{ __('Suspend') }}</x-button>
                                </form>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <p class="text-sm text-ink-muted">{{ __('No staff users yet.') }}</p>
            @endforelse
        </div>

        <div class="mt-4">
            <x-pagination :paginator="$staffUsers" />
        </div>
    </x-card>
</x-layouts.admin>
