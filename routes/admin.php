<?php

use App\Http\Controllers\Admin\AccommodationReservationPaymentController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GoogleLoginController;
use App\Http\Controllers\Admin\MeetingRequestController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PaymentModeController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\ReservationCancellationController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Overview: DashboardController itself redirects staff without the
        // overview segment to their first permitted segment.
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::middleware('admin.segment:users,view')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        });

        Route::middleware('admin.segment:users,manage')->group(function () {
            Route::patch('/users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
            Route::patch('/users/{user}/restore', [UserController::class, 'restore'])->name('users.restore');
            Route::patch('/users/{user}/host/verify', [UserController::class, 'verifyHost'])->name('users.host.verify');
            Route::patch('/users/{user}/host/unverify', [UserController::class, 'unverifyHost'])->name('users.host.unverify');
        });

        Route::middleware('admin.segment:chat,manage')->group(function () {
            Route::get('/chats/create', [AdminChatController::class, 'create'])->name('chats.create');
        });

        Route::middleware('admin.segment:chat,view')->group(function () {
            Route::get('/chats', [AdminChatController::class, 'index'])->name('chats.index');
            Route::get('/chats/{conversation}', [AdminChatController::class, 'show'])->name('chats.show')->whereNumber('conversation');
        });

        Route::middleware('admin.segment:chat,manage')->group(function () {
            Route::post('/chats/{conversation}/messages', [AdminChatController::class, 'storeMessage'])->name('chats.messages.store');
            Route::post('/chats/users/{user}', [AdminChatController::class, 'start'])->name('chats.start');
        });

        Route::middleware('admin.segment:billing,view')->group(function () {
            Route::get('/billing', BillingController::class)->name('billing.index');
        });

        Route::middleware('admin.segment:billing,manage')->group(function () {
            Route::patch('/billing/{unlock}/void', [BillingController::class, 'void'])->name('billing.void');
            Route::patch('/billing/{unlock}/restore', [BillingController::class, 'restore'])->name('billing.restore');
        });

        Route::middleware('admin.segment:refunds,view')->group(function () {
            Route::get('/refunds', RefundController::class)->name('refunds.index');
        });

        Route::middleware('admin.segment:refunds,manage')->group(function () {
            Route::patch('/billing/appointment-payments/{payment}/refund', [BillingController::class, 'refundAppointment'])->name('billing.appointments.refund');
            Route::patch('/refunds/{payment}/refund', [RefundController::class, 'refund'])->name('refunds.refund');
        });

        Route::middleware('admin.segment:meeting_requests,view')->group(function () {
            Route::get('/meeting-requests', [MeetingRequestController::class, 'index'])->name('meeting-requests.index');
            Route::get('/meeting-requests/{meetingRequest}', [MeetingRequestController::class, 'show'])->name('meeting-requests.show');
        });

        Route::middleware('admin.segment:meeting_requests,manage')->group(function () {
            Route::post('/meeting-requests/{meetingRequest}/notify', [MeetingRequestController::class, 'notifyCandidate'])->name('meeting-requests.notify');
            Route::patch('/meeting-requests/{meetingRequest}/schedule', [MeetingRequestController::class, 'schedule'])->name('meeting-requests.schedule');
            Route::patch('/meeting-requests/{meetingRequest}/decline', [MeetingRequestController::class, 'decline'])->name('meeting-requests.decline');
            Route::patch('/meeting-requests/{meetingRequest}/reopen', [MeetingRequestController::class, 'reopen'])->name('meeting-requests.reopen');
        });

        Route::middleware('admin.segment:housing,view')->group(function () {
            Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
            Route::get('/properties/{property}', [PropertyController::class, 'show'])->name('properties.show');
            Route::get('/accommodation-payments', [AccommodationReservationPaymentController::class, 'index'])->name('accommodation-payments.index');
            Route::get('/reservation-cancellations', [ReservationCancellationController::class, 'index'])->name('reservation-cancellations.index');
        });

        Route::middleware('admin.segment:housing,manage')->group(function () {
            Route::patch('/properties/{property}/approve', [PropertyController::class, 'approve'])->name('properties.approve');
            Route::patch('/properties/{property}/reject', [PropertyController::class, 'reject'])->name('properties.reject');
            Route::patch('/properties/{property}/request-changes', [PropertyController::class, 'requestChanges'])->name('properties.requestChanges');
            Route::patch('/properties/{property}/suspend', [PropertyController::class, 'suspend'])->name('properties.suspend');
            Route::patch('/properties/{property}/reactivate', [PropertyController::class, 'reactivate'])->name('properties.reactivate');
            Route::patch('/accommodation-payments/{payment}/release', [AccommodationReservationPaymentController::class, 'release'])->name('accommodation-payments.release');
            Route::patch('/accommodation-payments/{payment}/refund', [AccommodationReservationPaymentController::class, 'refund'])->name('accommodation-payments.refund');
            Route::patch('/reservation-cancellations/{reservation}/request-confirmation', [ReservationCancellationController::class, 'requestSeekerConfirmation'])->name('reservation-cancellations.request-confirmation');
            Route::patch('/reservation-cancellations/{reservation}/confirm-cancellation', [ReservationCancellationController::class, 'confirmCancellation'])->name('reservation-cancellations.confirm-cancellation');
            Route::patch('/reservation-cancellations/{reservation}/reject', [ReservationCancellationController::class, 'reject'])->name('reservation-cancellations.reject');
        });

        Route::middleware('admin.segment:pages,view')->group(function () {
            Route::get('/pages', [PageController::class, 'index'])->name('pages.index');
            Route::get('/pages/create', [PageController::class, 'create'])->name('pages.create');
            Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('pages.edit');
        });

        Route::middleware('admin.segment:pages,manage')->group(function () {
            Route::post('/pages', [PageController::class, 'store'])->name('pages.store');
            Route::put('/pages/{page}', [PageController::class, 'update'])->name('pages.update');
            Route::delete('/pages/{page}', [PageController::class, 'destroy'])->name('pages.destroy');
        });

        Route::middleware('admin.segment:google_login,view')->group(function () {
            Route::get('/services/google-login', [GoogleLoginController::class, 'edit'])->name('services.google-login.edit');
        });

        Route::middleware('admin.segment:google_login,manage')->group(function () {
            Route::put('/services/google-login', [GoogleLoginController::class, 'update'])->name('services.google-login.update');
        });

        Route::middleware('admin.segment:payment_mode_paypal,view')->group(function () {
            Route::get('/payment-mode/paypal', [PaymentModeController::class, 'editPayPal'])->name('payment-mode.paypal.edit');
        });

        Route::middleware('admin.segment:payment_mode_paypal,manage')->group(function () {
            Route::put('/payment-mode/paypal', [PaymentModeController::class, 'updatePayPal'])->name('payment-mode.paypal.update');
        });

        Route::middleware('admin.segment:payment_mode_fonepay,view')->group(function () {
            Route::get('/payment-mode/fonepay', [PaymentModeController::class, 'editFonepay'])->name('payment-mode.fonepay.edit');
        });

        Route::middleware('admin.segment:payment_mode_fonepay,manage')->group(function () {
            Route::put('/payment-mode/fonepay', [PaymentModeController::class, 'updateFonepay'])->name('payment-mode.fonepay.update');
        });

        Route::middleware('admin.segment:settings,view')->group(function () {
            Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        });

        Route::middleware('admin.segment:settings,manage')->group(function () {
            Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
            Route::put('/settings/free-preview', [SettingsController::class, 'updateFreePreview'])
                ->name('settings.free-preview.update');
            Route::put('/settings/applicant-free-preview', [SettingsController::class, 'updateApplicantFreePreview'])
                ->name('settings.applicant-free-preview.update');
            Route::put('/settings/appointment-deposit', [SettingsController::class, 'updateAppointmentDeposit'])
                ->name('settings.appointment.update');
            Route::put('/settings/accommodation-reserve', [SettingsController::class, 'updateAccommodationReserve'])
                ->name('settings.accommodation-reserve.update');
            Route::put('/settings/location-autocomplete', [SettingsController::class, 'updateLocationAutocomplete'])
                ->name('settings.location-autocomplete.update');
        });

        Route::middleware('admin.segment:role_management,view')->group(function () {
            Route::get('/role-management', [RoleManagementController::class, 'index'])->name('role-management.index');
            Route::get('/role-management/roles', [RoleManagementController::class, 'indexRoles'])->name('role-management.roles.index');
            Route::get('/role-management/staff', [RoleManagementController::class, 'indexStaff'])->name('role-management.staff.index');
        });

        Route::middleware('admin.segment:role_management,manage')->group(function () {
            Route::post('/role-management/roles', [RoleManagementController::class, 'storeRole'])->name('role-management.roles.store');
            Route::put('/role-management/roles/{adminRole}', [RoleManagementController::class, 'updateRole'])->name('role-management.roles.update');
            Route::delete('/role-management/roles/{adminRole}', [RoleManagementController::class, 'destroyRole'])->name('role-management.roles.destroy');

            Route::post('/role-management/staff', [RoleManagementController::class, 'storeStaffUser'])->name('role-management.staff.store');
            Route::patch('/role-management/staff/{user}/role', [RoleManagementController::class, 'updateStaffRole'])->name('role-management.staff.role');
            Route::patch('/role-management/staff/{user}/suspend', [RoleManagementController::class, 'suspendStaffUser'])->name('role-management.staff.suspend');
            Route::patch('/role-management/staff/{user}/restore', [RoleManagementController::class, 'restoreStaffUser'])->name('role-management.staff.restore');
        });
    });
