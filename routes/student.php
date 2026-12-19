<?php

use App\Http\Controllers\Student\AccommodationReservationController;
use App\Http\Controllers\Student\ApplicationController;
use App\Http\Controllers\Student\AppointmentController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\EducationController;
use App\Http\Controllers\Student\ExperienceController;
use App\Http\Controllers\Student\HousingInquiryController;
use App\Http\Controllers\Student\MatchController;
use App\Http\Controllers\Student\ProfileController;
use App\Http\Controllers\Student\ProfilePhotoController;
use App\Http\Controllers\Student\ResumeController;
use App\Http\Controllers\Student\SkillController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/matches', MatchController::class)->name('matches.index');
        Route::post('/matches/refresh', [MatchController::class, 'refresh'])->name('matches.refresh');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/photo', [ProfilePhotoController::class, 'store'])->name('profile.photo.store');
        Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');

        Route::post('/resume', [ResumeController::class, 'store'])->name('resume.store');
        Route::delete('/resume', [ResumeController::class, 'destroy'])->name('resume.destroy');
        Route::get('/resume/download', [ResumeController::class, 'download'])->middleware('throttle:20,1')->name('resume.download');
        Route::get('/resume/uploaded', [ResumeController::class, 'downloadUploaded'])->name('resume.uploaded');

        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{vacancy}', [ApplicationController::class, 'store'])->name('applications.store');
        Route::patch('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])->name('applications.withdraw');

        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
        Route::get('/appointments/scheduled', [AppointmentController::class, 'scheduled'])->name('appointments.scheduled');
        Route::get('/appointments/{notification}/schedule', [AppointmentController::class, 'schedule'])->name('appointments.schedule');
        Route::post('/appointments/{notification}/pay', [AppointmentController::class, 'pay'])->name('appointments.pay');
        Route::patch('/appointments/{notification}/reject', [AppointmentController::class, 'decline'])->name('appointments.reject');
        Route::get('/appointments/payments/{payment}/demo', [AppointmentController::class, 'demo'])->name('appointments.payments.demo');
        Route::post('/appointments/payments/{payment}/demo/approve', [AppointmentController::class, 'demoApprove'])->name('appointments.payments.demo.approve');
        Route::get('/appointments/payments/{payment}/return/{gateway}', [AppointmentController::class, 'paymentReturn'])->name('appointments.payments.return');
        Route::get('/appointments/payments/{payment}/cancel/{gateway}', [AppointmentController::class, 'paymentCancel'])->name('appointments.payments.cancel');
        Route::get('/appointments/payments/{payment}/chat', [AppointmentController::class, 'chat'])->name('appointments.chat');
        Route::post('/appointments/payments/{payment}/messages', [AppointmentController::class, 'storeMessage'])->name('appointments.messages.store');

        Route::get('/housing-inquiries', [HousingInquiryController::class, 'index'])->name('housing-inquiries.index');
        Route::get('/housing-inquiries/{inquiry}', [HousingInquiryController::class, 'show'])->name('housing-inquiries.show');
        Route::post('/housing-inquiries/{property}', [HousingInquiryController::class, 'store'])->name('housing-inquiries.store');
        Route::post('/housing-inquiries/{inquiry}/messages', [HousingInquiryController::class, 'storeMessage'])->name('housing-inquiries.messages.store');
        Route::patch('/housing-inquiries/{inquiry}/withdraw', [HousingInquiryController::class, 'withdraw'])->name('housing-inquiries.withdraw');

        Route::get('/accommodation-reservations', [AccommodationReservationController::class, 'index'])->name('accommodation-reservations.index');
        Route::get('/accommodation-reservations/{reservation}', [AccommodationReservationController::class, 'show'])->name('accommodation-reservations.show');
        Route::post('/accommodation-reservations/{property}', [AccommodationReservationController::class, 'store'])->name('accommodation-reservations.store');
        Route::patch('/accommodation-reservations/{reservation}/cancel', [AccommodationReservationController::class, 'cancel'])->name('accommodation-reservations.cancel');
        Route::get('/accommodation-reservations/{reservation}/payment/return/{gateway}', [AccommodationReservationController::class, 'paymentReturn'])->name('accommodation-reservations.payments.return');
        Route::get('/accommodation-reservations/{reservation}/payment/cancel/{gateway}', [AccommodationReservationController::class, 'paymentCancel'])->name('accommodation-reservations.payments.cancel');
        Route::post('/accommodation-reservations/{reservation}/arrive', [AccommodationReservationController::class, 'arrive'])->name('accommodation-reservations.arrive');
        Route::post('/accommodation-reservations/{reservation}/mismatch', [AccommodationReservationController::class, 'reportMismatch'])->name('accommodation-reservations.mismatch');
        Route::post('/accommodation-reservations/{reservation}/cancellation-confirm', [AccommodationReservationController::class, 'confirmCancellation'])->name('accommodation-reservations.cancellation-confirm');
        Route::post('/accommodation-reservations/{reservation}/cancellation-reject', [AccommodationReservationController::class, 'rejectCancellation'])->name('accommodation-reservations.cancellation-reject');

        Route::post('/experiences', [ExperienceController::class, 'store'])->name('experiences.store');
        Route::put('/experiences/{experience}', [ExperienceController::class, 'update'])->name('experiences.update');
        Route::delete('/experiences/{experience}', [ExperienceController::class, 'destroy'])->name('experiences.destroy');

        Route::post('/educations', [EducationController::class, 'store'])->name('educations.store');
        Route::put('/educations/{education}', [EducationController::class, 'update'])->name('educations.update');
        Route::delete('/educations/{education}', [EducationController::class, 'destroy'])->name('educations.destroy');

        Route::post('/skills', [SkillController::class, 'store'])->name('skills.store');
        Route::put('/skills/{skill}', [SkillController::class, 'update'])->name('skills.update');
        Route::delete('/skills/{skill}', [SkillController::class, 'destroy'])->name('skills.destroy');
    });
