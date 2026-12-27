<?php

use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use App\Modules\NusaNet\ReportingOperations\Http\Web\OperationsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell'])->prefix('platform/operations')->name('platform.operations.')->group(function (): void {
    Route::get('/', [OperationsController::class, 'platform'])->name('index');
    Route::post('/reviews', [OperationsController::class, 'platformReview'])->name('review');
});
Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class])->prefix('tenant/operations')->name('tenant.operations.')->group(function (): void {
    Route::get('/', [OperationsController::class, 'tenant'])->name('index');
    Route::post('/reviews', [OperationsController::class, 'tenantReview'])->name('review');
});
