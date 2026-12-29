<?php

use App\Http\Controllers\ActiveBusinessController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tableau-de-bord');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'create'])->name('login');
    Route::post('/connexion', [AuthController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/choix-entreprise', [ActiveBusinessController::class, 'create'])->name('business.choose');
    Route::post('/choix-entreprise', [ActiveBusinessController::class, 'store'])->name('business.activate');

    // Toute page qui lit ou écrit des données d'une entreprise va dans ce groupe.
    Route::middleware('business')->group(function () {
        Route::get('/tableau-de-bord', DashboardController::class)->name('dashboard');
    });
});
