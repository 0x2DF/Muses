<?php

use Illuminate\Support\Facades\Route;

// `can:admin` (unlike a custom middleware) is also re-applied by Livewire on component updates.
Route::middleware(['auth', 'verified', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('/', 'pages::admin.dashboard')->name('dashboard');

    foreach (['projects' => 'project', 'services' => 'service', 'users' => 'user', 'devices' => 'device', 'categories' => 'category'] as $resource => $parameter) {
        Route::livewire($resource, "pages::admin.{$resource}.index")->name("{$resource}.index");
        Route::livewire("{$resource}/create", "pages::admin.{$resource}.form")->name("{$resource}.create");
        Route::livewire("{$resource}/{{$parameter}}/edit", "pages::admin.{$resource}.form")->name("{$resource}.edit");
    }
});
