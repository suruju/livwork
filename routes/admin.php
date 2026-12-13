<?php

use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GoogleLoginController;
use App\Http\Controllers\Admin\MeetingRequestController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/billing', BillingController::class)->name('billing.index');
        Route::patch('/billing/{unlock}/void', [BillingController::class, 'void'])->name('billing.void');
        Route::patch('/billing/{unlock}/restore', [BillingController::class, 'restore'])->name('billing.restore');
        Route::patch('/billing/appointment-payments/{payment}/refund', [BillingController::class, 'refundAppointment'])->name('billing.appointments.refund');

        Route::get('/refunds', RefundController::class)->name('refunds.index');
        Route::patch('/refunds/{payment}/refund', [RefundController::class, 'refund'])->name('refunds.refund');

        Route::get('/meeting-requests', [MeetingRequestController::class, 'index'])->name('meeting-requests.index');
        Route::get('/meeting-requests/{meetingRequest}', [MeetingRequestController::class, 'show'])->name('meeting-requests.show');
        Route::post('/meeting-requests/{meetingRequest}/notify', [MeetingRequestController::class, 'notifyCandidate'])->name('meeting-requests.notify');
        Route::patch('/meeting-requests/{meetingRequest}/schedule', [MeetingRequestController::class, 'schedule'])->name('meeting-requests.schedule');
        Route::patch('/meeting-requests/{meetingRequest}/decline', [MeetingRequestController::class, 'decline'])->name('meeting-requests.decline');
        Route::patch('/meeting-requests/{meetingRequest}/reopen', [MeetingRequestController::class, 'reopen'])->name('meeting-requests.reopen');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
        Route::patch('/users/{user}/restore', [UserController::class, 'restore'])->name('users.restore');
        Route::patch('/users/{user}/host/verify', [UserController::class, 'verifyHost'])->name('users.host.verify');
        Route::patch('/users/{user}/host/unverify', [UserController::class, 'unverifyHost'])->name('users.host.unverify');

        Route::resource('/pages', PageController::class)->except(['show']);

        Route::get('/services/google-login', [GoogleLoginController::class, 'edit'])->name('services.google-login.edit');
        Route::put('/services/google-login', [GoogleLoginController::class, 'update'])->name('services.google-login.update');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::put('/settings/free-preview', [SettingsController::class, 'updateFreePreview'])
            ->name('settings.free-preview.update');
        Route::put('/settings/applicant-free-preview', [SettingsController::class, 'updateApplicantFreePreview'])
            ->name('settings.applicant-free-preview.update');
        Route::put('/settings/appointment-deposit', [SettingsController::class, 'updateAppointmentDeposit'])
            ->name('settings.appointment.update');
        Route::put('/settings/location-autocomplete', [SettingsController::class, 'updateLocationAutocomplete'])
            ->name('settings.location-autocomplete.update');
    });
