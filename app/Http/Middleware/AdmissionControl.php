<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AdmissionControl
{
    /**
     * Handle an incoming request.
     *
     * Counts in-flight web requests in the cache and, once the configured
     * ceiling is reached, short-circuits new requests with a friendly
     * busy page (503 + Retry-After) instead of letting an overloaded
     * server (PHP workers, database) collapse. The count is decremented
     * in a finally block, so admitted requests always release their slot.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isEnabled() || $this->isExempt($request)) {
            return $next($request);
        }

        $limit = (int) config('admission.max_concurrent', 0);

        if ($limit <= 0) {
            return $next($request);
        }

        $key = 'admission:in-flight';

        try {
            // Ensure the counter exists with a TTL so a hard-killed request
            // cannot leak a slot forever, then claim a slot atomically.
            Cache::add($key, 0, (int) config('admission.counter_ttl', 120));

            $current = Cache::increment($key);
        } catch (Throwable) {
            // Fail open: if the counter store is unavailable, serving the
            // request is better than rejecting everyone.
            return $next($request);
        }

        if ($current === false) {
            return $next($request);
        }

        if ($current > $limit) {
            $this->release($key);

            return $this->busyResponse($request);
        }

        try {
            return $next($request);
        } finally {
            $this->release($key);
        }
    }

    private function isEnabled(): bool
    {
        return (bool) config('admission.enabled', true);
    }

    private function isExempt(Request $request): bool
    {
        // Health check and static assets must never be shed.
        return $request->is('up') || $request->is('build/*') || $request->is('503.html');
    }

    private function release(string $key): void
    {
        try {
            $remaining = Cache::decrement($key);

            if ($remaining !== false && $remaining <= 0) {
                Cache::forget($key);
            }
        } catch (Throwable) {
            // Best effort only; the counter TTL is the backstop.
        }
    }

    private function busyResponse(Request $request): Response
    {
        $min = max(1, (int) config('admission.retry_after_min', 5));
        $max = max($min, (int) config('admission.retry_after_max', 15));
        $retryAfter = random_int($min, $max);

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()
                ->json(['message' => 'LivWork is busy right now. Please wait a few seconds and try again.'], 503)
                ->header('Retry-After', (string) $retryAfter);
        }

        return response()
            ->view('errors.503', ['retryAfter' => $retryAfter], 503)
            ->header('Retry-After', (string) $retryAfter);
    }
}
