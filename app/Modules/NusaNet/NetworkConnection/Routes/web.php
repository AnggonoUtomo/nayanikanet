<?php

use App\Core\Modules\EnsureModuleActive;
use App\Modules\NusaNet\NetworkConnection\Http\Web\ConnectionController;
use App\Modules\NusaNet\NetworkConnection\Http\Web\ConnectionSwitchController;
use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use Illuminate\Support\Facades\Route;

foreach (['tenant', 'platform'] as $scope) {
    Route::middleware(['web', 'auth', 'throttle:application-shell', EnsureModuleActive::class, ...($scope === 'tenant' ? [RequireOperatorContext::class] : [])])->prefix($scope.'/network-connections')->name($scope.'.network-connections.')->group(function () use ($scope) {
        Route::get('/', [ConnectionController::class, 'index'])->name('index');
        if ($scope === 'tenant') {
            Route::post('/routers/{router}/switches', [ConnectionSwitchController::class, 'store'])->whereUlid('router')->name('switches.store');
            Route::post('/switches/{switch}/cancel', [ConnectionSwitchController::class, 'cancel'])->whereUlid('switch')->name('switches.cancel');
            Route::post('/', [ConnectionController::class, 'store'])->name('store');
        } else {
            Route::post('/switches/{switch}/review', [ConnectionSwitchController::class, 'review'])->whereUlid('switch')->name('switches.review');
            Route::post('/{connection}/tunnel', [ConnectionController::class, 'provision'])->whereUlid('connection')->name('tunnel');
            Route::post('/{connection}/direct', [ConnectionController::class, 'provisionDirect'])->whereUlid('connection')->name('direct');
        }
        Route::get('/{connection}', [ConnectionController::class, 'show'])->whereUlid('connection')->name('show');
        Route::post('/{connection}/transition', [ConnectionController::class, 'transition'])->whereUlid('connection')->name('transition');
    });
}
