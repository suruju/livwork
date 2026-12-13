<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminSegment;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateStaffUserRequest;
use App\Http\Requests\Admin\SaveAdminRoleRequest;
use App\Models\AdminRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleManagementController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.role-management.roles.index');
    }

    public function indexRoles(Request $request): View
    {
        return view('admin.role-management.roles', [
            'roles' => AdminRole::query()
                ->withCount('users')
                ->orderBy('name')
                ->get(),
            'segmentOptions' => AdminSegment::options(),
            'levelOptions' => [
                'none' => __('No access'),
                'view' => __('View'),
                'manage' => __('Manage'),
            ],
            'canManage' => $request->user()->canAccessAdminSegment('role_management', 'manage'),
        ]);
    }

    public function indexStaff(Request $request): View
    {
        return view('admin.role-management.staff', [
            'roles' => AdminRole::query()->orderBy('name')->get(),
            'staffUsers' => User::query()
                ->where('role', UserRole::Admin)
                ->with('staffRole')
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'canManage' => $request->user()->canAccessAdminSegment('role_management', 'manage'),
            'isSuperAdmin' => $request->user()->isSuperAdmin(),
        ]);
    }

    public function storeRole(SaveAdminRoleRequest $request): RedirectResponse
    {
        AdminRole::query()->create($request->roleData());

        return back()->with('status', __('Staff role created.'));
    }

    public function updateRole(SaveAdminRoleRequest $request, AdminRole $adminRole): RedirectResponse
    {
        $adminRole->update($request->roleData());

        return back()->with('status', __('Staff role updated.'));
    }

    public function destroyRole(AdminRole $adminRole): RedirectResponse
    {
        if ($adminRole->users()->exists()) {
            return back()->withErrors([
                'role' => __('This role is still assigned to staff users. Reassign them before deleting it.'),
            ]);
        }

        $adminRole->delete();

        return back()->with('status', __('Staff role deleted.'));
    }

    public function storeStaffUser(CreateStaffUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::query()->create([
            'name' => $validated['name'],
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => UserRole::Admin,
            'staff_role_id' => $validated['staff_role_id'] ?? null,
            'email_verified_at' => now(),
            'role_confirmed_at' => now(),
        ]);

        return back()->with('status', __('Staff user created.'));
    }

    public function updateStaffRole(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);
        abort_if($user->is($request->user()), 403);

        $validated = $request->validate([
            'staff_role_id' => ['nullable', 'integer', 'exists:admin_roles,id'],
        ]);

        $staffRoleId = $validated['staff_role_id'] ?? null;

        if ($staffRoleId === null && ! $request->user()->isSuperAdmin()) {
            return back()->withErrors([
                'staff_role_id' => __('Only super administrators can grant full access.'),
            ]);
        }

        $user->update(['staff_role_id' => $staffRoleId]);

        return back()->with('status', __('Staff user role updated.'));
    }

    public function suspendStaffUser(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);
        abort_if($user->is($request->user()), 403);

        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403);
        }

        $user->update([
            'suspended_at' => now(),
            'suspension_reason' => __('Suspended from Role Management.'),
        ]);

        return back()->with('status', __('Staff user suspended.'));
    }

    public function restoreStaffUser(User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);

        $user->update([
            'suspended_at' => null,
            'suspension_reason' => null,
        ]);

        return back()->with('status', __('Staff user restored.'));
    }
}
