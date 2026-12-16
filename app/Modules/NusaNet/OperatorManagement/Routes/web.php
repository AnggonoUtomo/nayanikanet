<?php

use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use App\Modules\NusaNet\OperatorManagement\Http\Web\MembershipController;
use App\Modules\NusaNet\OperatorManagement\Http\Web\OperatorController;
use App\Modules\NusaNet\OperatorManagement\Http\Web\OperatorSettingsController;
use App\Modules\NusaNet\OperatorManagement\Http\Web\TenantWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class])->prefix('tenant/settings')->name('tenant.settings.')->group(function (): void {
    Route::get('/', [OperatorSettingsController::class, 'index'])->name('index');
    Route::put('/', [OperatorSettingsController::class, 'update'])->name('update');
});

Route::middleware(['web', 'auth', 'throttle:application-shell'])->group(function (): void {
    $controller = OperatorController::class;
    Route::get('/platform/operators', [$controller, 'index'])->name('operators.index');
    Route::get('/platform/operators/create', [$controller, 'create'])->name('operators.create');
    Route::post('/platform/operators', [$controller, 'store'])->name('operators.store');
    Route::get('/platform/operators/{operator}', [$controller, 'show'])->whereUlid('operator')->name('operators.show');
    Route::put('/platform/operators/{operator}', [$controller, 'update'])->whereUlid('operator')->name('operators.update');
    Route::post('/platform/operators/{operator}/activation/{membership}', [$controller, 'resend'])->whereUlid(['operator', 'membership'])->middleware('throttle:1,1')->name('operators.activation');
    $workspace = TenantWorkspaceController::class;
    Route::get('/tenant/select', [$workspace, 'select'])->name('tenant.select');
    Route::post('/tenant/context', [$workspace, 'switch'])->name('tenant.context');
    Route::get('/tenant', [$workspace, 'index'])->middleware(RequireOperatorContext::class)->name('tenant.dashboard');
});

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class])->prefix('tenant/members')->name('tenant.members.')->group(function (): void {
    $controller = MembershipController::class;
    Route::get('/', [$controller, 'index'])->name('index');
    Route::post('/', [$controller, 'store'])->name('store');
    Route::put('/{membership}', [$controller, 'update'])->whereUlid('membership')->name('update');
    Route::post('/{membership}/activation', [$controller, 'resend'])->whereUlid('membership')->middleware('throttle:1,1')->name('activation');
});
