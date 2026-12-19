<?php

use App\Modules\NusaNet\LocalConnector\Http\Api\ConnectorController;
use App\Modules\NusaNet\LocalConnector\Http\Middleware\ConnectorTransport;
use Illuminate\Support\Facades\Route;

Route::prefix('api/connector/v1')->name('api.connector.v1.')->middleware(['api', ConnectorTransport::class])->group(function () {
    Route::post('jobs/lease', [ConnectorController::class, 'lease'])->middleware('throttle:connector-jobs')->name('jobs.lease');
    Route::post('jobs/{id}/ack', [ConnectorController::class, 'ack'])->whereUlid('id')->middleware('throttle:connector-jobs')->name('jobs.ack');
    Route::post('jobs/{id}/result', [ConnectorController::class, 'result'])->whereUlid('id')->middleware('throttle:connector-jobs')->name('jobs.result');
    Route::post('heartbeat', [ConnectorController::class, 'heartbeat'])->middleware('throttle:connector-heartbeat')->name('heartbeat');
    Route::post('pair', [ConnectorController::class, 'pair'])->middleware('throttle:connector-pair')->name('pair');
    Route::post('identity', [ConnectorController::class, 'identity'])->middleware('throttle:connector-identity')->name('identity');
});
