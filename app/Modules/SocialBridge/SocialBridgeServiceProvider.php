<?php

namespace App\Modules\SocialBridge;

use App\Modules\SocialBridge\Http\Controllers\OAuthController;
use App\Modules\SocialBridge\Services\OAuthService;
use App\Modules\SocialBridge\Services\SocialBridgeService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class SocialBridgeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/social_bridge.php', 'social_bridge');

        $this->app->singleton(SocialBridgeService::class);
        $this->app->singleton(OAuthService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');

        if (file_exists(__DIR__.'/routes/api.php')) {
            Route::middleware(['api', 'auth:sanctum', 'tenant'])
                ->prefix('api/v1/social-bridge')
                ->group(__DIR__.'/routes/api.php');
        }

        // T-251b: OAuth callback — AWAM. Pembekal (Meta/TikTok) mengalihkan
        // pelayar ke sini tanpa sesi kita; kebenaran = `state` sekali guna.
        // Had kadar 20/minit setiap IP.
        Route::middleware(['api', 'throttle:20,1'])
            ->prefix('api/v1/social-bridge/oauth')
            ->group(function () {
                Route::get('/{platform}/callback', [OAuthController::class, 'callback']);
            });
    }
}
