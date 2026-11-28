<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'throttle:120,1'])->group(function () {
    Route::get('/admin/business/{id}', [PlatformController::class, 'detail'])->whereNumber('id');
    Route::get('/admin/{section?}', [PlatformController::class, 'index'])->whereIn('section', ['overview', 'businesses', 'users', 'plans', 'payments', 'audit', 'settings', 'system']);
    Route::post('/admin/plans/{id?}', [PlatformController::class, 'plan'])->whereNumber('id');
    foreach (['subscription', 'payment', 'business'] as $action) {
        Route::post('/admin/business/{id}/'.$action, [PlatformController::class, $action])->whereNumber('id');
    }
    Route::post('/admin/settings', [PlatformController::class, 'settings']);
    foreach (['team', 'locations', 'settings', 'subscription'] as $page) {
        Route::get('/'.$page, [ShopController::class, $page]);
    }
    Route::post('/team/invite', [ShopController::class, 'invite']);
    Route::post('/team/{id}', [ShopController::class, 'staff'])->whereNumber('id');
    Route::post('/locations/{id}', [ShopController::class, 'branch'])->whereNumber('id');
    Route::post('/settings', [ShopController::class, 'save']);
    Route::get('/account', [AccountController::class, 'profile']);
    Route::post('/account', [AccountController::class, 'save']);
    Route::post('/account/password', [AccountController::class, 'password']);
    Route::post('/account/close', [AccountController::class, 'close']);
    Route::get('/verify-email', [AccountController::class, 'verifyNotice'])->name('verification.notice');
    Route::post('/email/verification-notification', [AccountController::class, 'resend'])->middleware('throttle:3,1');
    Route::get('/verify-email/{id}/{hash}', [AccountController::class, 'verify'])->middleware('signed')->name('verification.verify');
});
Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/forgot-password', [AccountController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [AccountController::class, 'sendReset']);
    Route::get('/reset-password/{token}', [AccountController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AccountController::class, 'reset']);
    Route::get('/invitation/{token}', [ShopController::class, 'acceptForm']);
    Route::post('/invitation/{token}',[ShopController::class, 'accept']);
});
