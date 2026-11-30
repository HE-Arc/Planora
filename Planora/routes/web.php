<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EventController;

Route::resource('events', EventController::class);
Route::get('/', [EventController::class, 'index'])->name('events.index');

Route::resource('users', UserController::class);
Route::get('/email', [UserController::class, 'emailForm'])->name('users.set');
Route::post('/email', [UserController::class, 'checkEmail'])->name('users.check');
Route::get('/login', [UserController::class, 'loginForm'])->name('users.login');
Route::get('/register', [UserController::class, 'registerForm'])->name('users.register');

// Route::post('/logout', [AuthController::class, 'logout'])
//     ->name('logout');
