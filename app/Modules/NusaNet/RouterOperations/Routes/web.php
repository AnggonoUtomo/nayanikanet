<?php

use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use App\Modules\NusaNet\RouterOperations\Http\Web\NetworkAccountsController;
use App\Modules\NusaNet\RouterOperations\Http\Web\RoutersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class])->prefix('tenant/routers')->name('tenant.routers.')->group(function () {
    Route::get('/', [RoutersController::class, 'index'])->name('index');
    Route::post('/', [RoutersController::class, 'store'])->name('store');
    Route::post('/{id}/requests', [RoutersController::class, 'request'])->whereUlid('id')->name('request');
});

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class])->prefix('tenant/network-accounts')->name('tenant.network-accounts.')->group(function () {
    Route::get('/', [NetworkAccountsController::class, 'index'])->name('index');
    Route::post('/', [NetworkAccountsController::class, 'store'])->name('store');
    Route::post('/{id}/transitions', [NetworkAccountsController::class, 'transition'])->whereUlid('id')->name('transition');
});
