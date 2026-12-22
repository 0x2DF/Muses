<?php

use App\Http\Controllers\ServiceStatusController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('services/status', ServiceStatusController::class)->middleware('throttle:30,1')->name('services.status');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => auth()->user()->is_admin
        ? redirect()->route('admin.dashboard')
        : view('dashboard'))->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
