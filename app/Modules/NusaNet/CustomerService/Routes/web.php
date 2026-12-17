<?php

use App\Core\Modules\EnsureModuleActive;
use App\Modules\NusaNet\CustomerService\Http\Web\CustomerController;
use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class, EnsureModuleActive::class])->prefix('tenant/customers')->name('tenant.customers.')->group(function (): void {
    Route::get('/', [CustomerController::class, 'index'])->name('index');
    Route::post('/', [CustomerController::class, 'store'])->name('store');
    Route::get('/import', [CustomerController::class, 'import'])->name('import');
    Route::get('/template', [CustomerController::class, 'template'])->name('template');
    Route::post('/preview', [CustomerController::class, 'preview'])->name('preview');
    Route::post('/commit', [CustomerController::class, 'commit'])->name('commit');
    Route::get('/{customer}', [CustomerController::class, 'show'])->whereUlid('customer')->name('show');
    Route::put('/{customer}', [CustomerController::class, 'update'])->whereUlid('customer')->name('update');
    Route::delete('/{customer}', [CustomerController::class, 'destroy'])->whereUlid('customer')->name('destroy');
});
