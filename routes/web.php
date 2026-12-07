<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\BposController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\PublicSite\LandingController;
use App\Http\Controllers\PublicSite\LegalController;
use Illuminate\Support\Facades\Route;

// T-248 §11: laman pemasaran awam AI BIJAN (rasmi di https://ai.bijan.my).
// Pengguna yang sudah log masuk pergi terus ke aplikasi; tetamu nampak laman jualan.
Route::get('/', [LandingController::class, 'index'])
    ->middleware('throttle:120,1')
    ->name('landing');

// T-248 §11: halaman perundangan awam yang dipautkan dari footer laman jualan.
Route::get('/privasi', [LegalController::class, 'privasi'])->name('legal.privasi');
Route::get('/terma', [LegalController::class, 'terma'])->name('legal.terma');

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

Route::prefix('app')->group(function () {
    Route::get('/', [AppController::class, 'dashboard'])->name('app.dashboard');
    Route::get('/dashboard', [AppController::class, 'papanPemuka'])->name('app.papan-pemuka');
    Route::get('/bpos', [BposController::class, 'hub'])->name('app.bpos');
    Route::get('/{module}', [AppController::class, 'module'])->name('app.module');
});

// T-243: B-POS launcher. The handoff out needs a session; the way back in is
// signed by the shared secret and rate-limited, so it works without one.
Route::get('/sso/bpos', [BposController::class, 'masuk'])->middleware('throttle:10,1')->name('sso.bpos.masuk');
Route::get('/sso/bpos/keluar', [BposController::class, 'keluar'])->middleware('auth')->name('sso.bpos.keluar');
