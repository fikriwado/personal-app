<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Dashboard\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'create'])->name('home');

Route::get('/register', [RegisterController::class, 'create'])->name('register');

Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('forgot-password');

Route::get('/app/dashboard', [DashboardController::class, 'index'])->name('app.dashboard');
