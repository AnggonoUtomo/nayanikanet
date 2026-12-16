<?php

use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Http\Web\OperatorSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class])->prefix('tenant/settings')->name('tenant.settings.')->group(function (): void {
    Route::get('/', [OperatorSettingsController::class, 'index'])->name('index');
    Route::put('/', [OperatorSettingsController::class, 'update'])->name('update');
});
