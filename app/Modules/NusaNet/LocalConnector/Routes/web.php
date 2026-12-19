<?php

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
