<?php

use App\Modules\SocialBridge\Http\Controllers\OAuthController;
use App\Modules\SocialBridge\Http\Controllers\SocialBridgeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SocialBridge Routes — siaran silang sosial (asal: Post Bridge)
|--------------------------------------------------------------------------
|
| Prefix: /api/v1/social-bridge
|
*/

// Akaun
Route::get('/accounts', [SocialBridgeController::class, 'accounts'])->middleware('perm:social_bridge.view');

// T-251b: OAuth one-click connect (start sahaja; callback awam didaftar dalam ServiceProvider).
Route::get('/oauth/{platform}/start', [OAuthController::class, 'mula'])->middleware('perm:social_bridge.manage');
Route::post('/accounts', [SocialBridgeController::class, 'connectAccount'])->middleware('perm:social_bridge.manage');
Route::delete('/accounts/{id}', [SocialBridgeController::class, 'disconnectAccount'])->middleware('perm:social_bridge.manage');

// Catatan
Route::get('/posts', [SocialBridgeController::class, 'index'])->middleware('perm:social_bridge.view');
Route::post('/posts', [SocialBridgeController::class, 'store'])->middleware('perm:social_bridge.manage');
Route::get('/posts/{id}', [SocialBridgeController::class, 'show'])->middleware('perm:social_bridge.view');
Route::post('/posts/{id}/schedule', [SocialBridgeController::class, 'schedule'])->middleware('perm:social_bridge.manage');
Route::post('/posts/{id}/publish', [SocialBridgeController::class, 'publish'])->middleware('perm:social_bridge.execute');

// Ringkasan
Route::get('/summary', [SocialBridgeController::class, 'summary'])->middleware('perm:social_bridge.view');

// T-248 Fasa 5: polisi autonomi + kelulusan + henti kecemasan
Route::get('/policy', [SocialBridgeController::class, 'policy'])->middleware('perm:social_bridge.view');
Route::put('/policy', [SocialBridgeController::class, 'updatePolicy'])->middleware('perm:social_bridge.manage');
Route::post('/emergency-stop', [SocialBridgeController::class, 'emergencyStop'])->middleware('perm:social_bridge.execute');
Route::get('/approvals', [SocialBridgeController::class, 'approvals'])->middleware('perm:social_bridge.view');
Route::post('/posts/{id}/approve', [SocialBridgeController::class, 'approve'])->middleware('perm:social_bridge.manage');
