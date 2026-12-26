<?php

use App\Modules\NusaNet\LocalConnector\Http\Middleware\ConnectorTransport;
use App\Modules\NusaNet\RouterOperations\Http\Api\NetworkJobsController;
use App\Modules\NusaNet\RouterOperations\Http\Api\RouterJobsController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/connector/v1/network-jobs')->name('api.connector.v1.network-jobs.')->middleware(['api', ConnectorTransport::class, 'throttle:connector-jobs'])->group(function () {
    $c = NetworkJobsController::class;
    Route::post('/lease', [$c, 'lease'])->name('lease');
    Route::post('/{id}/ack', [$c, 'ack'])->whereUlid('id')->name('ack');
    Route::post('/{id}/result', [$c, 'result'])->whereUlid('id')->name('result');
});

Route::prefix('api/connector/v1/router-jobs')->name('api.connector.v1.router-jobs.')->middleware(['api', ConnectorTransport::class, 'throttle:connector-jobs'])->group(function () {
    Route::post('/lease', [RouterJobsController::class, 'lease'])->name('lease');
    Route::post('/{id}/ack', [RouterJobsController::class, 'ack'])->whereUlid('id')->name('ack');
    Route::post('/{id}/result', [RouterJobsController::class, 'result'])->whereUlid('id')->name('result');
});
