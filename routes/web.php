<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('setup', [SetupController::class, 'edit'])->name('setup.edit');
    Route::post('setup', [SetupController::class, 'store'])->name('setup.store');
});

Route::middleware(['auth', 'verified', 'setup.complete'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
