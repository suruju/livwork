<x-layouts.admin :title="__('Role Manage')" :heading="__('Role Manage')">
    @if ($canManage)
        <x-card :title="__('Create role')" :description="__('Set the access level your staff get for each admin segment. Leaving a segment on “No access” hides it completely.')">
            <form method="POST" action="{{ route('admin.role-management.roles.store') }}" class="space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input name="name" :label="__('Role name')" required maxlength="120" placeholder="{{ __('e.g. Finance') }}" />
                    <x-input name="slug" :label="__('Slug')" maxlength="140" :hint="__('Optional. Auto-generated from the name when blank.')" placeholder="finance" />
                </div>

                <x-input name="description" :label="__('Description')" maxlength="500" placeholder="{{ __('e.g. Billing and refunds only') }}" />

                @include('admin.role-management.partials.segment-fields', ['currentSegments' => []])

                <x-button type="submit">{{ __('Create role') }}</x-button>
            </form>
        </x-card>
    @endif

    <x-card :title="__('Staff roles')" :description="__('Admin accounts without a staff role are super administrators with full access. Each role below controls which admin segments its users can view or manage.')">
        @if ($roles->isEmpty())
            <x-empty-state :title="__('No staff roles yet')" :description="__('Create your first staff role to start restricting admin access by segment.')" />
        @else
            <div class="space-y-4">
                @foreach ($roles as $role)
                    <article class="rounded-2xl border border-line bg-panel-strong/40 p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-ink">{{ $role->name }}</p>
                                    <x-badge variant="neutral">{{ $role->slug }}</x-badge>
                                    <x-badge variant="brand">{{ trans_choice(':count staff user|:count staff users', $role->users_count) }}</x-badge>
                                </div>

                                @if ($role->description)
                                    <p class="mt-1 text-sm text-ink-muted">{{ $role->description }}</p>
                                @endif

                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach ($segmentOptions as $segmentValue => $segmentLabel)
                                        @php($level = $role->segmentLevel($segmentValue))
                                        @if ($level !== 'none')
                                            <x-badge :variant="$level === 'manage' ? 'success' : 'info'">{{ $segmentLabel }}: {{ $level === 'manage' ? __('Manage') : __('View') }}</x-badge>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            @if ($canManage)
                                <form method="POST" action="{{ route('admin.role-management.roles.destroy', $role) }}" onsubmit="return confirm(@js(__('Delete this staff role?')))">
                                    @csrf
                                    @method('DELETE')
                                    <x-button type="submit" variant="danger">{{ __('Delete role') }}</x-button>
                                </form>
                            @endif
                        </div>

                        @if ($canManage)
                            <details class="mt-4 border-t border-line/70 pt-4">
                                <summary class="cursor-pointer text-sm font-medium text-brand-700">{{ __('Edit role') }}</summary>

                                <form method="POST" action="{{ route('admin.role-management.roles.update', $role) }}" class="mt-4 space-y-4">
                                    @csrf
                                    @method('PUT')

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <x-input name="name" :label="__('Role name')" :value="$role->name" required maxlength="120" />
                                        <x-input name="slug" :label="__('Slug')" :value="$role->slug" maxlength="140" :hint="__('Optional. Lowercase letters, numbers, and dashes.')" />
                                    </div>

                                    <x-input name="description" :label="__('Description')" :value="$role->description" maxlength="500" />

                                    @include('admin.role-management.partials.segment-fields', ['currentSegments' => $role->segments ?? []])

                                    <x-button type="submit">{{ __('Save role') }}</x-button>
                                </form>
                            </details>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </x-card>
</x-layouts.admin>
