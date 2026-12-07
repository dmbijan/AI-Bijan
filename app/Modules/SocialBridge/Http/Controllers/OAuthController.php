<?php

namespace App\Modules\SocialBridge\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SocialBridge\Services\OAuthService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * OAuth connect flow for Meta (Facebook + Instagram) and TikTok.
 *
 * - `mula()` is authenticated + tenant-scoped (perm `social_bridge.manage`)
 *   and only returns the provider authorize URL.
 * - `callback()` is public (the provider redirects here, without our session)
 *   and is rate-limited. It never echoes provider error text or tokens: only
 *   a short whitelisted code travels back to the app screen.
 */
class OAuthController extends Controller
{
    public function __construct(private OAuthService $oauth) {}

    /** GET /api/v1/social-bridge/oauth/{platform}/start → {url}. */
    public function mula(Request $request, string $platform): JsonResponse
    {
        if (! in_array($platform, OAuthService::PLATFORMS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Platform ini tidak menyokong OAuth. Sambung secara manual.',
                'meta' => ['supported' => OAuthService::PLATFORMS],
            ], 422);
        }

        if (! $this->oauth->dikonfigurasi($platform)) {
            return response()->json([
                'success' => false,
                'message' => 'OAuth for this platform is not configured yet. Set the app credentials in .env.',
                'meta' => ['configured' => false],
            ], 503);
        }

        $ctx = app(TenantContext::class);

        return response()->json([
            'success' => true,
            'url' => $this->oauth->urlMula(
                $platform,
                (int) $ctx->id(),
                (int) $request->user()->id,
                $request->query('redirect'),
            ),
        ]);
    }

    /** GET /api/v1/social-bridge/oauth/{platform}/callback (public, throttled). */
    public function callback(Request $request, string $platform): RedirectResponse
    {
        $tujuan = $this->pautanApp();

        if (! in_array($platform, OAuthService::PLATFORMS, true)) {
            return redirect($tujuan.'?oauth_error=unsupported_platform');
        }

        // Pembekal boleh memulangkan ?error=access_denied — jangan dedah teks mentah.
        if ($request->filled('error')) {
            return redirect($tujuan.'?oauth_error=denied');
        }

        if (! $this->oauth->dikonfigurasi($platform)) {
            return redirect($tujuan.'?oauth_error=not_configured');
        }

        $hasil = $this->oauth->tukar(
            $platform,
            (string) $request->query('code', ''),
            (string) $request->query('state', ''),
        );

        if (! $hasil['ok']) {
            return redirect($tujuan.'?oauth_error='.rawurlencode($hasil['kod']));
        }

        $pautan = $tujuan.'?connected='.rawurlencode($platform).'&count='.(int) $hasil['akaun'];

        if (! empty($hasil['redirect'])) {
            $pautan .= '&next='.rawurlencode($hasil['redirect']);
        }

        return redirect($pautan);
    }

    private function pautanApp(): string
    {
        return url('/app/social');
    }
}
