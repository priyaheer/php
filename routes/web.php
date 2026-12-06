<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\Auth\AdminSessionController;
use App\Http\Controllers\Auth\FirebaseSessionController;
use App\Http\Controllers\Auth\UserSessionController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/login', function () {
    return Auth::guard('web')->check()
        ? redirect()->route('home')
        : view('auth.login');
})->name('login');

Route::post('/auth/firebase', [FirebaseSessionController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('auth.firebase');

Route::middleware('auth:web')->group(function (): void {
    Route::get('/home', HomeController::class)->name('home');
    Route::post('/logout', [UserSessionController::class, 'destroy'])->name('logout');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('/login', [AdminSessionController::class, 'store'])
        ->middleware('throttle:admin-login')
        ->name('login.store');

    Route::middleware('auth:admin')->group(function (): void {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');
    });
});
