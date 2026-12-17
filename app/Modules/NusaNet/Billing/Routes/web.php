<?php

use App\Core\Modules\EnsureModuleActive;
use App\Modules\NusaNet\Billing\Http\Web\BillingReportController;
use App\Modules\NusaNet\Billing\Http\Web\InvoiceController;
use App\Modules\NusaNet\Billing\Http\Web\PaymentController;
use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class, EnsureModuleActive::class])->prefix('tenant/invoices')->name('tenant.invoices.')->group(function () {
    Route::get('/', [InvoiceController::class, 'index'])->name('index');
    Route::post('/preview', [InvoiceController::class, 'preview'])->name('preview');
    Route::post('/', [InvoiceController::class, 'store'])->name('store');
    Route::get('/{invoice}', [InvoiceController::class, 'show'])->whereUlid('invoice')->name('show');
    Route::post('/{invoice}/transition', [InvoiceController::class, 'transition'])->whereUlid('invoice')->name('transition');
});

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class, EnsureModuleActive::class])->group(function () {
    Route::get('/tenant/billing-report', [BillingReportController::class, 'index'])->name('tenant.billing-report.index');
    Route::post('/tenant/billing-report/export', [BillingReportController::class, 'export'])->name('tenant.billing-report.export');
    $controller = PaymentController::class;
    Route::get('/tenant/payments', [$controller, 'index'])->name('tenant.payments.index');
    Route::get('/tenant/payments/{payment}', [$controller, 'show'])->whereUlid('payment')->name('tenant.payments.show');
    Route::post('/tenant/invoices/{invoice}/payments', [$controller, 'store'])->whereUlid('invoice')->name('tenant.payments.store');
    Route::post('/tenant/payments/{payment}/void', [$controller, 'void'])->whereUlid('payment')->name('tenant.payments.void');
    Route::get('/tenant/payments/{payment}/receipt', [$controller, 'receipt'])->whereUlid('payment')->name('tenant.payments.receipt');
    Route::get('/tenant/payments/{payment}/proof', [$controller, 'proof'])->whereUlid('payment')->name('tenant.payments.proof');
});
