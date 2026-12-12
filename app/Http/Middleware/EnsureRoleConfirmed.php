<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoleConfirmed
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null
            && ! $user->isAdmin()
            && ! $user->hasConfirmedRole()
            && ! $request->routeIs('onboarding.role', 'onboarding.role.update', 'logout')) {
            return redirect()->route('onboarding.role');
        }

        return $next($request);
    }
}
