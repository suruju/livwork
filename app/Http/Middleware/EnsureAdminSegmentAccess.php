<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminSegmentAccess
{
    /**
     * Restrict an admin route to staff roles granting the segment at
     * (at least) the required level. Super admins always pass.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $segment, string $level = 'view'): Response
    {
        $user = $request->user();

        abort_if($user === null, 401);
        abort_unless($user->canAccessAdminSegment($segment, $level), 403);

        return $next($request);
    }
}
