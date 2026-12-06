<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\BposController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/app'));

// Observability (BAB 61) — tiada auth, tiada data sensitif
Route::get('/health', [HealthController::class, 'health']);
Route::get('/ready', [HealthController::class, 'ready']);
Route::get('/metrics', [HealthController::class, 'metrics'])->middleware('throttle:30,1');

Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register');
Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
Route::get('/reset-password/{token}', fn (string $token) => view('auth.reset-password', [
    'token' => $token,
    'email' => (string) request('email', ''),
]))->name('password.reset');

// Menu meja QR untuk pelanggan (awam)
Route::view('/meja/{token}', 'pos.menu-meja')->where('token', '[a-z0-9]{24}');

Route::prefix('app')->group(function () {
    Route::get('/', [AppController::class, 'dashboard'])->name('app.dashboard');
    Route::get('/bpos', [BposController::class, 'hub'])->name('app.bpos');
    Route::get('/{module}', [AppController::class, 'module'])->name('app.module');
});

// T-243: B-POS launcher. The handoff out needs a session; the way back in is
// signed by the shared secret and rate-limited, so it works without one.
Route::get('/sso/bpos', [BposController::class, 'masuk'])->middleware('throttle:10,1')->name('sso.bpos.masuk');
Route::get('/sso/bpos/keluar', [BposController::class, 'keluar'])->middleware('auth')->name('sso.bpos.keluar');

