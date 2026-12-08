<?php

use App\Http\Controllers\Api\ServiceRequestController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    Route::post('tokens', [TokenController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('tokens.store');

    Route::middleware('auth:sanctum')->group(function () {
        Route::delete('tokens/current', [TokenController::class, 'destroy'])->name('tokens.destroy');

        Route::apiResource('requests', ServiceRequestController::class)
            ->only(['index', 'store', 'show'])
            ->parameters(['requests' => 'serviceRequest']);

        Route::post('requests/{serviceRequest}/transition', [ServiceRequestController::class, 'transition'])
            ->name('requests.transition');
        Route::post('requests/{serviceRequest}/assign', [ServiceRequestController::class, 'assign'])
            ->name('requests.assign');
    });
});
