<?php

use App\Http\Controllers\Host\AccommodationReservationController;
use App\Http\Controllers\Host\DashboardController;
use App\Http\Controllers\Host\HousingInquiryController;
use App\Http\Controllers\Host\ProfileController;
use App\Http\Controllers\Host\ProfilePhotoController;
use App\Http\Controllers\Host\PropertyController;
use App\Http\Controllers\Host\PropertyImageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'host'])
    ->prefix('host')
    ->name('host.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/photo', [ProfilePhotoController::class, 'store'])->name('profile.photo.store');
        Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');

        Route::get('/inquiries', [HousingInquiryController::class, 'index'])->name('inquiries.index');
        Route::get('/inquiries/{inquiry}', [HousingInquiryController::class, 'show'])->name('inquiries.show');
        Route::post('/inquiries/{inquiry}/messages', [HousingInquiryController::class, 'storeMessage'])->name('inquiries.messages.store');
        Route::patch('/inquiries/{inquiry}/status', [HousingInquiryController::class, 'updateStatus'])->name('inquiries.status');

        Route::get('/reservations', [AccommodationReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/{reservation}', [AccommodationReservationController::class, 'show'])->name('reservations.show');
        Route::patch('/reservations/{reservation}/confirm', [AccommodationReservationController::class, 'confirm'])->name('reservations.confirm');
        Route::patch('/reservations/{reservation}/decline', [AccommodationReservationController::class, 'decline'])->name('reservations.decline');
        Route::post('/reservations/{reservation}/cancellation-request', [AccommodationReservationController::class, 'requestCancellation'])->name('reservations.cancellation-request.store');

        Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
        Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
        Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->name('properties.edit');
        Route::put('/properties/{property}', [PropertyController::class, 'update'])->name('properties.update');
        Route::get('/properties/{property}/preview', [PropertyController::class, 'preview'])->name('properties.preview');
        Route::patch('/properties/{property}/submit-review', [PropertyController::class, 'submitReview'])->name('properties.submitReview');
        Route::patch('/properties/{property}/close', [PropertyController::class, 'close'])->name('properties.close');
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');

        Route::post('/properties/{property}/photos', [PropertyImageController::class, 'store'])->name('properties.photos.store');
        Route::patch('/properties/{property}/photos/{image}/cover', [PropertyImageController::class, 'setCover'])->name('properties.photos.cover');
        Route::delete('/properties/{property}/photos/{image}', [PropertyImageController::class, 'destroy'])->name('properties.photos.destroy');
    });
