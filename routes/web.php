<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\WhatsApp\DeviceController;
use App\Http\Controllers\WhatsApp\WhatsAppController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LoginController::class, 'create'])->name('home');

Route::get('/register', [RegisterController::class, 'create'])->name('register');

Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('forgot-password');

Route::get('/app/dashboard', [DashboardController::class, 'index'])->name('app.dashboard');

Route::get('/app/whatsapp/devices', [DeviceController::class, 'index'])->name('app.whatsapp.devices.index');

Route::post('/app/whatsapp/devices', [DeviceController::class, 'store'])->name('app.whatsapp.devices.store');

Route::delete('/app/whatsapp/devices/{device}', [DeviceController::class, 'destroy'])->name('app.whatsapp.devices.destroy');

Route::post('/app/whatsapp/devices/{device}/qr', [DeviceController::class, 'qr'])->name('app.whatsapp.devices.qr');

Route::post('/app/whatsapp/devices/{device}/pair', [DeviceController::class, 'pair'])->name('app.whatsapp.devices.pair');

Route::get('/app/whatsapp/devices/{device}/status', [DeviceController::class, 'status'])->name('app.whatsapp.devices.status');

Route::post('/app/whatsapp/devices/{device}/logout', [DeviceController::class, 'logout'])->name('app.whatsapp.devices.logout');

Route::get('/app/whatsapp', [WhatsAppController::class, 'index'])->name('app.whatsapp');

Route::get('/app/whatsapp/{device}', [WhatsAppController::class, 'device'])->name('app.whatsapp.device');

Route::get('/app/whatsapp/{device}/{chat}', [WhatsAppController::class, 'chat'])->name('app.whatsapp.chat');
