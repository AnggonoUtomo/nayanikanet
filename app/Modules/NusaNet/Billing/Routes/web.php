<?php

use App\Core\Modules\EnsureModuleActive;
use App\Modules\NusaNet\Billing\Http\Web\InvoiceController;
use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class, EnsureModuleActive::class])->prefix('tenant/invoices')->name('tenant.invoices.')->group(function () {
    Route::get('/', [InvoiceController::class, 'index'])->name('index');
    Route::post('/preview', [InvoiceController::class, 'preview'])->name('preview');
    Route::post('/', [InvoiceController::class, 'store'])->name('store');
    Route::get('/{invoice}', [InvoiceController::class, 'show'])->whereUlid('invoice')->name('show');
    Route::post('/{invoice}/transition', [InvoiceController::class, 'transition'])->whereUlid('invoice')->name('transition');
});
