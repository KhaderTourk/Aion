<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'auth.login-form')->name('login');
    Route::livewire('/register', 'auth.register-form')->name('register');
});

Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'dashboard')->name('dashboard');
    Route::livewire('/projects/create', 'projects.project-form')->name('projects.create');
    Route::livewire('/projects/{project}', 'projects.project-workspace')->name('projects.show');
    Route::livewire('/account/kyc', 'account.kyc-upload')->name('account.kyc');
    Route::livewire('/account/wallet', 'account.wallet-link')->name('account.wallet');
});

Route::post('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');
