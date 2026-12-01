<?php

use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\EventGuestController;
use App\Http\Controllers\Admin\EventInvitationController;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Petugas\ScanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('/dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('events/{event}/guests', [EventGuestController::class, 'index'])->name('events.guests.index');
    Route::get('events/{event}/guests/add', [EventGuestController::class, 'create'])->name('events.guests.create');
    Route::post('events/{event}/guests', [EventGuestController::class, 'store'])->name('events.guests.store');
    Route::delete('events/{event}/guests/{guest}', [EventGuestController::class, 'destroy'])->name('events.guests.destroy');
    Route::post('events/{event}/guests/{guest}/qr', [EventGuestController::class, 'regenerateQr'])->name('events.guests.qr');
    Route::post('events/{event}/invitations', [EventInvitationController::class, 'store'])->name('events.invitations.store');

    Route::resource('events', EventController::class);
    Route::resource('guests', GuestController::class);

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
});

Route::middleware(['auth', 'role:admin,petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('events', [ScanController::class, 'index'])->name('events.index');
    Route::get('events/{event}/scan', [ScanController::class, 'show'])->name('scan.show');
    Route::post('events/{event}/scan', [ScanController::class, 'checkIn'])->name('scan.store');
    Route::get('events/{event}/search', [ScanController::class, 'search'])->name('scan.search');
});

require __DIR__.'/auth.php';
