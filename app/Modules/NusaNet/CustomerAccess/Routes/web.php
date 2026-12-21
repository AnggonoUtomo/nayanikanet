<?php

use App\Modules\NusaNet\CustomerAccess\Http\Web\CustomerAccessController;
use App\Modules\NusaNet\OperatorManagement\Http\Middleware\RequireOperatorContext;
use Illuminate\Support\Facades\Route;

Route::post('/tenant/customers/{customer}/access', [CustomerAccessController::class, 'store'])->whereUlid('customer')
    ->middleware(['web', 'auth', 'throttle:application-shell', RequireOperatorContext::class])->name('tenant.customers.access');
