<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\IcsController;
use App\Livewire\Admin\Users as AdminUsers;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Pending;
use App\Livewire\Auth\Register;
use App\Livewire\Calendar\Index as CalendarIndex;
use App\Livewire\Calendar\Settings as CalendarSettings;
use Illuminate\Support\Facades\Route;

Route::get('/ics/{token}.ics', IcsController::class)->name('ics')->middleware('throttle:60,1');

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
    Route::get('/pending', Pending::class)->name('pending');
});

Route::middleware(['auth', 'approved'])->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/', CalendarIndex::class)->name('home');
    Route::get('/calendars/{calendar}', CalendarSettings::class)->name('calendars.show');

    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::patch('/events/{event}/move', [EventController::class, 'move'])->name('events.move');

    Route::get('/admin/users', AdminUsers::class)->middleware('admin')->name('admin.users');
});
