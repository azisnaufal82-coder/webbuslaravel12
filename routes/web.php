<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\BusController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\RouteController as AdminRouteController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\User\BookingController as UserBookingController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\ProfileController;
use Illuminate\Support\Facades\Route;

// ===== Publik =====
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.public');
Route::get('/schedules/{schedule}', [ScheduleController::class, 'show'])->name('schedules.show');

// ===== Auth (tamu) — dibatasi agar tidak bisa ditebak password-nya (brute force) =====
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ===== Pengguna (harus login) =====
Route::middleware('auth')->prefix('dashboard')->group(function () {
    Route::get('/', [UserDashboardController::class, 'index'])->name('user.dashboard');

    Route::get('/my-bookings', [UserBookingController::class, 'index'])->name('user.bookings');
    Route::post('/bookings', [UserBookingController::class, 'store'])->middleware('throttle:pesan')->name('user.bookings.store');
    Route::get('/bookings/{booking:booking_code}', [UserBookingController::class, 'show'])->name('user.bookings.show');
    Route::post('/bookings/{booking:booking_code}/proof', [UserBookingController::class, 'uploadProof'])->middleware('throttle:10,1')->name('user.bookings.proof');
    Route::post('/bookings/{booking:booking_code}/cancel', [UserBookingController::class, 'cancel'])->name('user.bookings.cancel');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('user.profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('user.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('user.profile.password');
});

// ===== Admin (login + role admin) =====
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('buses', BusController::class)->except(['show']);
    Route::resource('routes', AdminRouteController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/schedules', [AdminScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules', [AdminScheduleController::class, 'store'])->name('schedules.store');
    Route::match(['put', 'patch'], '/schedules/{schedule}', [AdminScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/{schedule}', [AdminScheduleController::class, 'destroy'])->name('schedules.destroy');

    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/proof', [AdminBookingController::class, 'proof'])->name('bookings.proof');
    Route::match(['put', 'patch'], '/bookings/{booking}', [AdminBookingController::class, 'update'])->name('bookings.update');

    Route::resource('users', AdminUserController::class)->only(['index', 'store', 'update', 'destroy']);
});
