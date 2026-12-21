<?php

use App\Modules\NusaNet\CustomerAccess\Http\Api\CustomerAuthController;
use App\Modules\NusaNet\CustomerAccess\Http\Api\CustomerDataController;
use App\Modules\NusaNet\CustomerAccess\Http\Middleware\CustomerApiBoundary;
use App\Modules\NusaNet\CustomerAccess\Http\Middleware\RequireCustomerAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('api/customer/v1')->name('api.customer.v1.')->middleware(['api', CustomerApiBoundary::class])->group(function (): void {
    Route::post('/auth/login', [CustomerAuthController::class, 'login'])->middleware('throttle:customer-login')->name('login');
    Route::middleware(['auth:customer', RequireCustomerAccess::class, 'throttle:customer-api'])->group(function (): void {
        Route::post('/auth/logout', [CustomerAuthController::class, 'logout'])->name('logout');
        Route::put('/auth/password', [CustomerAuthController::class, 'password'])->name('password');
        Route::get('/me', [CustomerDataController::class, 'me'])->name('me');
        Route::get('/subscriptions', [CustomerDataController::class, 'subscriptions'])->name('subscriptions.index');
        Route::get('/subscriptions/{subscription}', [CustomerDataController::class, 'subscription'])->whereUlid('subscription')->name('subscriptions.show');
        Route::get('/invoices', [CustomerDataController::class, 'invoices'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [CustomerDataController::class, 'invoice'])->whereUlid('invoice')->name('invoices.show');
        Route::get('/payments', [CustomerDataController::class, 'payments'])->name('payments.index');
        Route::get('/payments/{payment}', [CustomerDataController::class, 'payment'])->whereUlid('payment')->name('payments.show');
    });
});
