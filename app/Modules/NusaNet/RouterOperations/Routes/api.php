<?php

use App\Modules\NusaNet\LocalConnector\Http\Middleware\ConnectorTransport;
use App\Modules\NusaNet\RouterOperations\Http\Api\RouterJobsController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/connector/v1/router-jobs')->name('api.connector.v1.router-jobs.')->middleware(['api', ConnectorTransport::class, 'throttle:connector-jobs'])->group(function () {
    Route::post('/lease', [RouterJobsController::class, 'lease'])->name('lease');
    Route::post('/{id}/ack', [RouterJobsController::class, 'ack'])->whereUlid('id')->name('ack');
    Route::post('/{id}/result', [RouterJobsController::class, 'result'])->whereUlid('id')->name('result');
});
