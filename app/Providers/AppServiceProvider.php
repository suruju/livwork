<?php

namespace App\Providers;

use App\Models\StudentEducation;
use App\Models\StudentExperience;
use App\Models\StudentProfile;
use App\Models\StudentSkill;
use App\Models\Vacancy;
use App\Observers\StudentProfileObserver;
use App\Observers\StudentProfileSectionObserver;
use App\Observers\VacancyObserver;
use App\Services\Matching\Contracts\VacancyMatcher;
use App\Services\Matching\RuleBasedVacancyMatcher;
use App\Services\Notifications\NotificationPresenter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewContract;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(VacancyMatcher::class, RuleBasedVacancyMatcher::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::shouldBeStrict(! app()->isProduction());

        RateLimiter::for('location-autocomplete', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('contact', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Caps how fast match-refresh jobs may run, so a burst of profile
        // or vacancy edits cannot flood the database with rescans.
        RateLimiter::for('job-matches', function (): Limit {
            return Limit::perMinute(30);
        });

        StudentProfile::observe(StudentProfileObserver::class);
        StudentExperience::observe(StudentProfileSectionObserver::class);
        StudentEducation::observe(StudentProfileSectionObserver::class);
        StudentSkill::observe(StudentProfileSectionObserver::class);
        Vacancy::observe(VacancyObserver::class);

        View::composer('components.layouts.app', function (ViewContract $view): void {
            $user = auth()->user();

            if ($user === null) {
                $view->with('headerNotifications', collect())
                    ->with('headerUnreadCount', 0);

                return;
            }

            $presenter = app(NotificationPresenter::class);

            $notifications = $user->unreadNotifications()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->map(fn (DatabaseNotification $notification): array => [
                    'id' => $notification->id,
                    'message' => $presenter->messageFor($notification),
                    'url' => $presenter->urlFor($notification, $user),
                    'createdAt' => $notification->created_at,
                ])->values();

            // Only pay for the separate count query when the cap was hit;
            // below 10 unread the fetched rows already give the exact total.
            $unreadCount = $notifications->count() < 10
                ? $notifications->count()
                : $user->unreadNotifications()->count();

            $view->with('headerNotifications', $notifications)
                ->with('headerUnreadCount', $unreadCount);
        });
    }
}
