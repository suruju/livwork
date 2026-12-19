<?php

use App\Http\Controllers\Employer\ApplicationController;
use App\Http\Controllers\Employer\CandidateController;
use App\Http\Controllers\Employer\CompanyController;
use App\Http\Controllers\Employer\DashboardController;
use App\Http\Controllers\Employer\VacancyController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:employer'])
    ->prefix('employer')
    ->name('employer.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/company', [CompanyController::class, 'edit'])->name('company.edit');
        Route::put('/company', [CompanyController::class, 'update'])->name('company.update');

        Route::get('/vacancies', [VacancyController::class, 'index'])->name('vacancies.index');
        Route::get('/vacancies/create', [VacancyController::class, 'create'])->name('vacancies.create');
        Route::post('/vacancies', [VacancyController::class, 'store'])->name('vacancies.store');
        Route::get('/vacancies/{vacancy}/edit', [VacancyController::class, 'edit'])->name('vacancies.edit');
        Route::put('/vacancies/{vacancy}', [VacancyController::class, 'update'])->name('vacancies.update');
        Route::patch('/vacancies/{vacancy}/publish', [VacancyController::class, 'publish'])->name('vacancies.publish');
        Route::patch('/vacancies/{vacancy}/close', [VacancyController::class, 'close'])->name('vacancies.close');
        Route::delete('/vacancies/{vacancy}', [VacancyController::class, 'destroy'])->name('vacancies.destroy');

        Route::get('/vacancies/{vacancy}/candidates', [CandidateController::class, 'index'])->name('vacancies.candidates.index');
        Route::get('/vacancies/{vacancy}/candidates/{studentProfile}', [CandidateController::class, 'show'])->name('vacancies.candidates.show');
        Route::post('/vacancies/{vacancy}/candidates/{studentProfile}/shortlist', [CandidateController::class, 'toggleShortlist'])->name('vacancies.candidates.shortlist');
        Route::patch('/vacancies/{vacancy}/candidates/{studentProfile}/scheduled-status', [CandidateController::class, 'updateScheduledStatus'])->name('vacancies.candidates.scheduled-status');
        Route::patch('/vacancies/{vacancy}/candidates/{studentProfile}/reschedule', [CandidateController::class, 'reschedule'])->name('vacancies.candidates.reschedule');
        Route::post('/vacancies/{vacancy}/candidates/unlock', [CandidateController::class, 'unlock'])->name('vacancies.candidates.unlock');
        Route::get('/vacancies/{vacancy}/candidates/unlock/return/{gateway}', [CandidateController::class, 'unlockReturn'])->name('vacancies.candidates.unlock.return');
        Route::get('/vacancies/{vacancy}/candidates/unlock/cancel/{gateway}', [CandidateController::class, 'unlockCancel'])->name('vacancies.candidates.unlock.cancel');
        Route::post('/vacancies/{vacancy}/candidates/refresh', [CandidateController::class, 'refresh'])->name('vacancies.candidates.refresh');
        Route::post('/vacancies/{vacancy}/candidates/meeting', [CandidateController::class, 'requestMeeting'])->name('vacancies.candidates.meeting');

        Route::get('/appointments/{payment}/chat', [CandidateController::class, 'chat'])->name('appointments.chat');
        Route::post('/appointments/{payment}/messages', [CandidateController::class, 'storeMessage'])->name('appointments.messages.store');

        Route::get('/vacancies/{vacancy}/applicants', [ApplicationController::class, 'index'])->name('vacancies.applicants.index');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::post('/applications/{application}/shortlist', [ApplicationController::class, 'toggleShortlist'])->name('applications.shortlist');
        Route::patch('/applications/{application}/status', [ApplicationController::class, 'updateStatus'])->name('applications.status');
        Route::get('/applications/{application}/resume', [ApplicationController::class, 'resume'])->middleware('throttle:20,1')->name('applications.resume');
        Route::get('/applications/{application}/resume/uploaded', [ApplicationController::class, 'uploadedResume'])->name('applications.resume.uploaded');
    });
