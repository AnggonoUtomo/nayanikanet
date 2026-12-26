<?php

use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use App\Modules\NusaNet\RouterOperations\Http\Web\NetworkAccountsController;
use App\Modules\NusaNet\RouterOperations\Http\Web\NetworkJobsController;
use App\Modules\NusaNet\RouterOperations\Http\Web\RoutersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell'])->prefix('platform')->group(function () {
    $c = NetworkJobsController::class;
    Route::post('/network-connections/{connection}/writers/{id}', [$c, 'platformPrepare'])->whereUlid('connection')->whereUlid('id')->name('platform.network-jobs.writer');
    Route::post('/network-emergency', [$c, 'emergency'])->name('platform.network-jobs.emergency');
});

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class])->prefix('tenant/network-jobs')->name('tenant.network-jobs.')->group(function () {
    $c = NetworkJobsController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::post('/accounts/{id}', [$c, 'store'])->whereUlid('id')->name('store');
    Route::post('/{id}/cancel', [$c, 'cancel'])->whereUlid('id')->name('cancel');
    Route::post('/emergency', [$c, 'emergency'])->name('emergency');
    Route::post('/routers/{id}/writer', [$c, 'prepare'])->whereUlid('id')->name('writer');
});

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
