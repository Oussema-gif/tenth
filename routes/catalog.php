<?php

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'throttle:90,1'])->controller(CatalogController::class)->group(function () {
    Route::get('/catalog', 'manage');
    Route::post('/catalog/options/{id?}', 'save')->whereNumber('id');
    Route::post('/catalog/programs/{id}/enable', 'mode')->whereNumber('id');
    Route::get('/wallet/catalog', 'wallet');
    Route::post('/wallet/catalog/{id}/exchange', 'exchange')->whereNumber('id');
    Route::get('/customers/{id}', 'history')->whereNumber('id');
    Route::get('/wallet/cards/{id}/history', 'history')->whereNumber('id');
});
