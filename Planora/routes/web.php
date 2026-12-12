<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EventController;

Route::resource('events', EventController::class);
Route::get('/', [EventController::class, 'index'])->name('events.index');

Route::resource('users', UserController::class);
Route::get('/email', [UserController::class, 'emailForm'])->name('users.set');
Route::post('/email', [UserController::class, 'checkEmail'])->name('users.check');

Route::get('/login', [UserController::class, 'loginForm'])->name('users.loginForm');
Route::post('/login', [UserController::class, 'login'])->name('users.login');

Route::get('/register', [UserController::class, 'registerForm'])->name('users.registerForm');
Route::post('/register', [UserController::class, 'register'])->name('users.register');

Route::get('account', [UserController::class, 'account'])->name('users.account');
Route::post('/account/photo', [UserController::class, 'updatePhoto'])
    ->name('users.photo.update');

Route::post('/logout', [UserController::class, 'logout'])->name('users.logout');

Route::get('/EventDashboard', [EventController::class, 'eventsDashboard'])->name('events.dashboard');
// Route::post('/logout', [AuthController::class, 'logout'])
//     ->name('logout');
Route::post('/events/{event}/register', [EventController::class, 'register'])->name('events.register');
