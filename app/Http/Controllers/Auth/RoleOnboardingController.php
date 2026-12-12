<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleOnboardingController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasConfirmedRole() || $request->user()->isAdmin()) {
            return redirect()->route($request->user()->dashboardRouteName());
        }

        return view('auth.onboarding-role', [
            'roleOptions' => UserRole::selfRegistrationOptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string', Rule::in(UserRole::selfRegistrationValues())],
        ]);

        $role = UserRole::from($data['role']);
        $isHost = $role === UserRole::Host;

        $request->user()->forceFill([
            'role' => $role,
            'is_host' => $isHost,
            'host_verified_at' => $isHost ? now() : null,
            'role_confirmed_at' => now(),
        ])->save();

        return redirect()->route($role->dashboardRouteName())
            ->with('status', __('Welcome to LivWork.'));
    }
}
