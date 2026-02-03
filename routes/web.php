<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route ::middleware(['auth', 'verified']) ->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\SiteController::class, 'index']) ->name('dashboard');
    Route::post('/sites', [App\Http\Controllers\SiteController::class, 'store']) ->name('sites.store');
    Route::get('/sites/{site}', [App\Http\Controllers\SiteController::class, 'show']) ->name('sites.show');
    Route::get('/sites/{site}/check', [App\Http\Controllers\SiteController::class, 'check'])->name('sites.check');
    Route::delete('/sites/{site}', [App\Http\Controllers\SiteController::class, 'destroy'])->name('sites.destroy');
});
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
