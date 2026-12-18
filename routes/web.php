<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MeasurementEntryController;
use App\Http\Controllers\MeasurementTypeController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('setup', [SetupController::class, 'edit'])->name('setup.edit');
    Route::post('setup', [SetupController::class, 'store'])->name('setup.store');
});

Route::middleware(['auth', 'verified', 'setup.complete'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('measurements', [MeasurementTypeController::class, 'index'])
        ->name('measurements.index');
    Route::post('measurements/types', [MeasurementTypeController::class, 'store'])
        ->name('measurements.types.store');
    Route::patch('measurements/types/{type}', [MeasurementTypeController::class, 'update'])
        ->name('measurements.types.update');
    Route::post('measurements/types/{type}/archive', [MeasurementTypeController::class, 'archive'])
        ->name('measurements.types.archive');
    Route::post('measurements/types/{type}/restore', [MeasurementTypeController::class, 'restore'])
        ->name('measurements.types.restore');
    Route::delete('measurements/types/{type}', [MeasurementTypeController::class, 'destroy'])
        ->name('measurements.types.destroy');
    Route::post('measurements', [MeasurementEntryController::class, 'store'])
        ->name('measurements.store');
    Route::delete('measurements/entry', [MeasurementEntryController::class, 'destroy'])
        ->name('measurements.entries.destroy');
    Route::delete('measurements/{type}/value', [MeasurementEntryController::class, 'destroyValue'])
        ->name('measurements.values.destroy');
});

require __DIR__.'/settings.php';
