<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Pending;
use App\Livewire\Auth\Register;
use App\Livewire\Calendar\Index as CalendarIndex;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
    Route::get('/pending', Pending::class)->name('pending');
});

Route::middleware(['auth', 'approved'])->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/', CalendarIndex::class)->name('home');
});
