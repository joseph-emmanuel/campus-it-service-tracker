<?php

use App\Http\Controllers\ServiceRequestController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // The starter kit's post-login destination; the request list is our home page.
    Route::redirect('dashboard', 'requests')->name('dashboard');

    Route::resource('requests', ServiceRequestController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->parameters(['requests' => 'serviceRequest']);

    Route::post('requests/{serviceRequest}/transition', [ServiceRequestController::class, 'transition'])
        ->name('requests.transition');
    Route::post('requests/{serviceRequest}/assign', [ServiceRequestController::class, 'assign'])
        ->name('requests.assign');
});

require __DIR__.'/settings.php';
