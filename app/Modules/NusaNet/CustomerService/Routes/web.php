<?php

use App\Core\Modules\EnsureModuleActive;
use App\Modules\NusaNet\CustomerService\Http\Web\CustomerController;
use App\Modules\NusaNet\CustomerService\Http\Web\InternetPackageController;
use App\Modules\NusaNet\CustomerService\Http\Web\ServiceLocationController;
use App\Modules\NusaNet\CustomerService\Http\Web\SubscriptionController;
use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class, EnsureModuleActive::class])->prefix('tenant/subscriptions')->name('tenant.subscriptions.')->group(function (): void {
    Route::get('/', [SubscriptionController::class, 'index'])->name('index');
    Route::post('/', [SubscriptionController::class, 'store'])->name('store');
    Route::get('/{subscription}', [SubscriptionController::class, 'show'])->whereUlid('subscription')->name('show');
    Route::put('/{subscription}', [SubscriptionController::class, 'update'])->whereUlid('subscription')->name('update');
    Route::post('/{subscription}/status', [SubscriptionController::class, 'changeStatus'])->whereUlid('subscription')->name('status');
});

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class, EnsureModuleActive::class])->prefix('tenant/packages')->name('tenant.packages.')->group(function (): void {
    Route::get('/', [InternetPackageController::class, 'index'])->name('index');
    Route::post('/', [InternetPackageController::class, 'store'])->name('store');
    Route::put('/{package}', [InternetPackageController::class, 'update'])->whereUlid('package')->name('update');
});

Route::middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class, EnsureModuleActive::class])->prefix('tenant/customers')->name('tenant.customers.')->group(function (): void {
    Route::get('/', [CustomerController::class, 'index'])->name('index');
    Route::post('/', [CustomerController::class, 'store'])->name('store');
    Route::get('/import', [CustomerController::class, 'import'])->name('import');
    Route::get('/template', [CustomerController::class, 'template'])->name('template');
    Route::post('/preview', [CustomerController::class, 'preview'])->name('preview');
    Route::post('/commit', [CustomerController::class, 'commit'])->name('commit');
    Route::get('/{customer}', [CustomerController::class, 'show'])->whereUlid('customer')->name('show');
    Route::post('/{customer}/locations', [ServiceLocationController::class, 'store'])->whereUlid('customer')->name('locations.store');
    Route::put('/{customer}/locations/{location}', [ServiceLocationController::class, 'update'])->whereUlid('customer')->whereUlid('location')->name('locations.update');
    Route::delete('/{customer}/locations/{location}', [ServiceLocationController::class, 'destroy'])->whereUlid('customer')->whereUlid('location')->name('locations.destroy');
    Route::put('/{customer}', [CustomerController::class, 'update'])->whereUlid('customer')->name('update');
    Route::delete('/{customer}', [CustomerController::class, 'destroy'])->whereUlid('customer')->name('destroy');
});
