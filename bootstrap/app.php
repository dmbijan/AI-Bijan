<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi(); // SPA guna sesi cookie + CSRF (Sanctum)

        // Di belakang proksi tempatan (Cloudflare tunnel → 127.0.0.1): percayai
        // X-Forwarded-Proto supaya pautan & cookie dijana sebagai https.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // AUDIT BAB 90 (S1): rate limiting global — perlindungan abuse/brute-force
        $middleware->api(prepend: [
            \App\Http\Middleware\ThrottleRequests::class,
        ]);

        // Route-model binding (SubstituteBindings) is a priority middleware and
        // otherwise resolves models BEFORE `tenant` sets TenantContext — every
        // tenant-scoped model bound from a URL segment then 404s despite the
        // record existing (e.g. invoicing invoices show/cancel/download-pdf).
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\ResolveTenant::class,
        );

        // AUDIT BAB 90 (S2/S3/S4): security headers + CSP
        $middleware->append(\App\Http\Middleware\SecureHeaders::class);

        // ⚠️ PENTING: Livewire memanggil `/livewire/update` melalui AJAX dan
        // laluan itu TIDAK melalui `authMiddleware` panel Filament. Tanpa
        // middleware ini dalam kumpulan `web`, widget/resource Livewire
        // berjalan TANPA TenantContext → semua query pulang 0 rekod dan
        // KPI memaparkan "Tiada Syarikat Aktif".
        $middleware->web(append: [
            \App\Http\Middleware\ResolveFilamentTenant::class,
        ]);

        $middleware->alias([
            'tenant' => \App\Http\Middleware\ResolveTenant::class,
            'perm' => \App\Http\Middleware\RequirePermission::class,
            'company.scope' => \App\Http\Middleware\RequireCompanyScope::class,
            'platform' => \App\Http\Middleware\PlatformAdmin::class,
            'throttle.api' => \App\Http\Middleware\ThrottleRequests::class,
            'idempotent' => \App\Http\Middleware\IdempotencyMiddleware::class,
            'module' => \App\Http\Middleware\RequireModule::class,
            'apikey' => \App\Http\Middleware\AuthenticateApiKey::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
