<?php

use App\Modules\NusaNet\LocalConnector\Http\Web\ConnectorJobsController;
use App\Modules\NusaNet\LocalConnector\Http\Web\InstallationsController;
use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use Illuminate\Support\Facades\Route;

foreach (['tenant', 'platform'] as $scope) {
    Route::middleware(['web', 'auth', 'throttle:application-shell', ...($scope === 'tenant' ? [RequireOperatorContext::class] : [])])->prefix($scope.'/connectors')->name($scope.'.connectors.')->group(function () {
        Route::get('/', [InstallationsController::class, 'index'])->name('index');
        Route::post('/tokens', [InstallationsController::class, 'issue'])->name('issue');
        Route::get('/downloads/{platform}', [InstallationsController::class, 'download'])->whereIn('platform', ['windows-amd64', 'linux-amd64'])->name('download');
        Route::post('/{type}/{id}/revoke', [InstallationsController::class, 'revoke'])->whereIn('type', ['tokens', 'installations'])->whereUlid('id')->name('revoke');
    });
}

foreach (['tenant', 'platform'] as $scope) {
    Route::middleware(['web', 'auth', 'throttle:application-shell', ...($scope === 'tenant' ? [RequireOperatorContext::class] : [])])->prefix($scope.'/connector-jobs')->name($scope.'.connector-jobs.')->group(function () {
        Route::get('/', [ConnectorJobsController::class, 'index'])->name('index');
        Route::post('/', [ConnectorJobsController::class, 'store'])->name('store');
        Route::post('/{id}/cancel', [ConnectorJobsController::class, 'cancel'])->whereUlid('id')->name('cancel');
        Route::get('/{id}/diagnostics', [ConnectorJobsController::class, 'diagnostics'])->whereUlid('id')->name('diagnostics');
    });
}
