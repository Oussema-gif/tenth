<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\FactorController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\ShopController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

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
    Route::post('/settings/announce', [ShopController::class, 'announce'])->middleware('throttle:3,1');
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
    Route::post('/invitation/{token}', [ShopController::class, 'accept']);
});

Route::middleware(['auth', 'throttle:8,1'])->prefix('two-factor')->controller(FactorController::class)->group(function () {
    Route::get('/', 'show');
    Route::post('/begin', 'begin');
    Route::post('/confirm', 'confirm');
    Route::post('/disable', 'disable');
    Route::get('/challenge', 'show');
    Route::post('/challenge', 'challenge');
});

Route::post('/account/logout', function (Request $request) {
    app(SessionController::class)->logout($request);

    return redirect('/');
})->middleware('auth');

Route::get('/branding/{file}', function (string $file) {
    $disk = Storage::disk('local');
    abort_unless($disk->exists('branding/'.$file), 404);

    return response()->file($disk->path('branding/'.$file), ['Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff']);
})->where('file', '[a-f0-9]{64}\.png');
