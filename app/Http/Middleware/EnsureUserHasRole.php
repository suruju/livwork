<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_if($user === null, 401);

        $allowedRoles = array_filter(
            array_map(static fn (string $role): ?UserRole => UserRole::tryFrom($role), $roles),
        );

        abort_unless(in_array($user->role, $allowedRoles, true), 403);

        return $next($request);
    }
}
