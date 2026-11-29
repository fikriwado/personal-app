<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Login')->name('home');

Route::inertia('/register', 'Register')->name('register');

Route::inertia('/forgot-password', 'ForgotPassword')->name('forgot-password');
