<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'landing.home-index')->name('home');

Route::livewire('/login', 'auth.login')
    ->middleware('guest')
    ->name('login');

Route::livewire('/register', 'auth.register')
    ->middleware('guest')
    ->name('register');

Route::post('/logout', function (Request $request) {
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::livewire('/customer', 'customer.index')
    ->name('customer.dashboard');
    
    Route::livewire('/dashboard', 'dashboard.owner-dashboard')
        ->name('dashboard');

    Route::livewire('/courts', 'courts.court-index')
        ->middleware('permission:court.view')
        ->name('courts.index');

    Route::livewire('/bookings', 'bookings.booking-index')
        ->middleware('permission:booking.view')
        ->name('bookings.index');

    Route::livewire('/rbac', 'rbac.role-manager')
        ->middleware('permission:rbac.manage')
        ->name('rbac.index');

    Route::livewire('/users', 'users.user-manager')
        ->middleware('permission:user.manage')
        ->name('users.index');
});