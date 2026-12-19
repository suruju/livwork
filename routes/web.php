<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\Auth\RoleOnboardingController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobBoardController;
use App\Http\Controllers\LocationAutocompleteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PropertyBoardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/contact', [ContactController::class, 'create'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');

Route::get('/location/autocomplete', [LocationAutocompleteController::class, 'suggest'])
    ->middleware('throttle:location-autocomplete')
    ->name('location.autocomplete');
Route::get('/location/resolve', [LocationAutocompleteController::class, 'resolve'])
    ->middleware('throttle:location-autocomplete')
    ->name('location.resolve');

Route::get('/jobs', [JobBoardController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{vacancy}', [JobBoardController::class, 'show'])->name('jobs.show');

Route::get('/housing', [PropertyBoardController::class, 'index'])->name('housing.index');
Route::get('/housing/{property}', [PropertyBoardController::class, 'show'])->name('housing.show');

Route::post('/payments/webhooks/paypal', [PaymentWebhookController::class, 'paypal'])
    ->middleware('throttle:60,1')
    ->name('payments.webhooks.paypal');
Route::post('/payments/webhooks/fonepay', [PaymentWebhookController::class, 'fonepay'])
    ->middleware('throttle:60,1')
    ->name('payments.webhooks.fonepay');

Route::get('/pages/{page:slug}', [PageController::class, 'show'])->name('pages.show');

Route::get('/home', DashboardController::class)
    ->middleware('auth')
    ->name('home');

Route::get('/auth/google/redirect', [SocialLoginController::class, 'redirect'])
    ->middleware(['guest', 'throttle:10,1'])
    ->name('auth.google.redirect');

Route::get('/auth/google/callback', [SocialLoginController::class, 'callback'])
    ->middleware('guest')
    ->name('auth.google.callback');

Route::middleware('auth')->group(function (): void {
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/account/settings', AccountSettingsController::class)->name('account.settings');

    Route::get('/messages', [ChatController::class, 'show'])->name('messages.index');
    Route::post('/messages', [ChatController::class, 'store'])->name('messages.store');

    Route::get('/onboarding/role', [RoleOnboardingController::class, 'show'])->name('onboarding.role');
    Route::put('/onboarding/role', [RoleOnboardingController::class, 'update'])->name('onboarding.role.update');
});
