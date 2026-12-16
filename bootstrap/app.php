<?php

use App\Http\Middleware\AdmissionControl;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAdminSegmentAccess;
use App\Http\Middleware\EnsureEmailVerified;
use App\Http\Middleware\EnsureRoleConfirmed;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsVerifiedHost;
use App\Http\Middleware\SecureHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')->group(base_path('routes/admin.php'));
            Route::middleware('web')->group(base_path('routes/employer.php'));
            Route::middleware('web')->group(base_path('routes/student.php'));
            Route::middleware('web')->group(base_path('routes/host.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'host' => EnsureUserIsVerifiedHost::class,
            'admin.segment' => EnsureAdminSegmentAccess::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'payments/webhooks/*',
        ]);

        $middleware->web(
            prepend: [
                // Shed load early with a friendly busy page once too many
                // requests are already in flight (see config/admission.php).
                AdmissionControl::class,
            ],
            append: [
                EnsureAccountIsActive::class,
                EnsureEmailVerified::class,
                EnsureRoleConfirmed::class,
                SecureHeaders::class,
            ],
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Show a friendly, branded wait page (with the Retry-After seconds)
        // instead of the stock 429 page. JSON callers keep the JSON response.
        $exceptions->render(function (TooManyRequestsHttpException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            $retryAfter = $exception->getHeaders()['Retry-After'] ?? 60;

            return response()
                ->view('errors.429', ['retryAfter' => is_numeric($retryAfter) ? (int) $retryAfter : 60], 429)
                ->header('Retry-After', (string) (is_numeric($retryAfter) ? (int) $retryAfter : 60));
        });
    })->create();
