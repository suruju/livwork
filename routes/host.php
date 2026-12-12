<?php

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
        Route::patch('/inquiries/{inquiry}/status', [HousingInquiryController::class, 'updateStatus'])->name('inquiries.status');

        Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
        Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
        Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->name('properties.edit');
        Route::put('/properties/{property}', [PropertyController::class, 'update'])->name('properties.update');
        Route::patch('/properties/{property}/publish', [PropertyController::class, 'publish'])->name('properties.publish');
        Route::patch('/properties/{property}/close', [PropertyController::class, 'close'])->name('properties.close');
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');

        Route::post('/properties/{property}/photos', [PropertyImageController::class, 'store'])->name('properties.photos.store');
        Route::delete('/properties/{property}/photos/{image}', [PropertyImageController::class, 'destroy'])->name('properties.photos.destroy');
    });
