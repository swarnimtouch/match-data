<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MatchPairsController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\DoctorController;
use Illuminate\Support\Facades\Route;

// Public Doctor Registration & Pharma Match Game Flow
Route::get('/', [DoctorController::class, 'create'])->name('doctors.create');
Route::post('/doctors', [DoctorController::class, 'store'])->name('doctors.store');

Route::prefix('game')->name('game.')->group(function () {
    Route::get('/play', [DoctorController::class, 'play'])->name('play');
    Route::post('/submit', [DoctorController::class, 'submit'])->name('submit');
});

// Admin Authentication & Dashboard
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/doctors', [DashboardController::class, 'doctors'])->name('doctors.index');
        Route::delete('/doctors/{doctor}', [DashboardController::class, 'destroy'])->name('doctors.destroy');
        Route::get('/doctors/export', [DashboardController::class, 'exportExcel'])->name('doctors.export');

        Route::get('/pairs', [MatchPairsController::class, 'index'])->name('pairs.index');
        Route::post('/pairs', [MatchPairsController::class, 'store'])->name('pairs.store');
        Route::post('/pairs/{matchItem}', [MatchPairsController::class, 'update'])->name('pairs.update');
        Route::patch('/pairs/{matchItem}/toggle', [MatchPairsController::class, 'toggleVisibility'])->name('pairs.toggle');
        Route::delete('/pairs/{matchItem}', [MatchPairsController::class, 'destroy'])->name('pairs.destroy');

        Route::get('/settings', [SiteSettingsController::class, 'edit'])->name('settings.edit');
        Route::post('/settings', [SiteSettingsController::class, 'update'])->name('settings.update');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
