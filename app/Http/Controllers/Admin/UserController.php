<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\RestoreUser;
use App\Actions\Admin\SetHostVerification;
use App\Actions\Admin\SuspendUser;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SuspendUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $this->queryString($request, 'search');
        $status = $this->queryString($request, 'status');
        $hostVerification = $this->queryString($request, 'host');

        $roleValue = $this->queryString($request, 'role');
        $role = $roleValue !== null ? UserRole::tryFrom($roleValue) : null;

        $users = User::query()
            ->when($search !== null, function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($role !== null, fn (Builder $query): Builder => $query->where('role', $role->value))
            ->when($status === 'active', fn (Builder $query): Builder => $query->whereNull('suspended_at'))
            ->when($status === 'suspended', fn (Builder $query): Builder => $query->whereNotNull('suspended_at'))
            ->when($hostVerification === 'verified', fn (Builder $query): Builder => $query
                ->where('is_host', true)
                ->whereNotNull('host_verified_at'))
            ->when($hostVerification === 'unverified', fn (Builder $query): Builder => $query
                ->where('is_host', true)
                ->whereNull('host_verified_at'))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search ?? '',
            'status' => $status ?? 'all',
            'hostVerification' => $hostVerification ?? 'all',
            'selectedRole' => $role,
            'roleOptions' => collect(UserRole::cases())
                ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->registrationLabel()])
                ->all(),
            'counts' => [
                'total' => User::query()->count(),
                'students' => User::query()->where('role', UserRole::Student->value)->count(),
                'employers' => User::query()->where('role', UserRole::Employer->value)->count(),
                'hosts' => User::query()->where('role', UserRole::Host->value)->count(),
                'suspended' => User::query()->whereNotNull('suspended_at')->count(),
                'verified_hosts' => User::query()
                    ->where('is_host', true)
                    ->whereNotNull('host_verified_at')
                    ->count(),
                'unverified_hosts' => User::query()
                    ->where('is_host', true)
                    ->whereNull('host_verified_at')
                    ->count(),
            ],
        ]);
    }

    public function show(User $user): View
    {
        $vacancyCounts = collect();

        if ($user->isStudent()) {
            $user->load([
                'studentProfile' => fn ($query) => $query->withCount(['applications', 'housingInquiries']),
            ]);
        } elseif ($user->isEmployer()) {
            $user->load([
                'company' => fn ($query) => $query->withCount(['vacancies', 'applications', 'vacancyUnlocks']),
            ]);

            if ($user->company !== null) {
                $vacancyCounts = $user->company->vacancies()
                    ->select('status')
                    ->selectRaw('count(*) as aggregate')
                    ->groupBy('status')
                    ->pluck('aggregate', 'status');
            }
        } elseif ($user->hasRole(UserRole::Host)) {
            $user->load([
                'hostProfile' => fn ($query) => $query->withCount(['properties', 'housingInquiries']),
            ]);
        }

        return view('admin.users.show', [
            'user' => $user,
            'vacancyCounts' => $vacancyCounts,
        ]);
    }

    public function suspend(
        SuspendUserRequest $request,
        User $user,
        SuspendUser $suspendUser,
    ): RedirectResponse {
        $suspendUser->handle($request->user(), $user, $request->validated('reason'));

        return back()->with('status', __('Account suspended.'));
    }

    public function restore(
        Request $request,
        User $user,
        RestoreUser $restoreUser,
    ): RedirectResponse {
        $restoreUser->handle($request->user(), $user);

        return back()->with('status', __('Account restored.'));
    }

    public function verifyHost(
        Request $request,
        User $user,
        SetHostVerification $setHostVerification,
    ): RedirectResponse {
        $setHostVerification->handle($request->user(), $user, true);

        return back()->with('status', __('Shared residence verified.'));
    }

    public function unverifyHost(
        Request $request,
        User $user,
        SetHostVerification $setHostVerification,
    ): RedirectResponse {
        $setHostVerification->handle($request->user(), $user, false);

        return back()->with('status', __('Shared residence verification removed.'));
    }

    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
