<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;

/**
 * T-248: pengesahan kunci API pelanggan untuk API AI (OpenAI-compatible).
 *
 * Kunci dihantar sebagai `Authorization: Bearer aib_...`. Yang disimpan dalam
 * DB hanyalah hash SHA-256. Kunci memberikan konteks tenant + skop —
 * TIADA sesi pengguna, TIADA X-Tenant daripada klien.
 */
class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next, string $skop = 'ai.read')
    {
        $token = $request->bearerToken() ?: $request->header('X-Api-Key');

        if (! is_string($token) || ! str_starts_with($token, 'aib_')) {
            return $this->tolak('Kunci API diperlukan (Authorization: Bearer aib_...).');
        }

        $kunci = ApiKey::withoutGlobalScope('tenant')
            ->where('hash', hash('sha256', $token))
            ->whereNull('revoked_at')
            ->first();

        if ($kunci === null) {
            return $this->tolak('Kunci API tidak sah atau telah dibatalkan.');
        }

        $skopDimiliki = (array) ($kunci->scopes ?? []);
        if (! in_array($skop, $skopDimiliki, true) && ! in_array('ai.admin', $skopDimiliki, true)) {
            return $this->tolak("Kunci API tiada skop '{$skop}'.", 403);
        }

        $tenant = Tenant::find($kunci->tenant_id);
        if ($tenant === null || ! $tenant->isUsable()) {
            return $this->tolak('Akaun syarikat tidak aktif.', 403);
        }

        $ctx = app(TenantContext::class);
        $ctx->set($tenant, null, ['ai_gateway.use', 'ai_gateway.wallet', 'ai_gateway.models']);
        $request->merge(['tenant_id' => $tenant->id]);
        $request->attributes->set('api_key', $kunci);

        // Kemas kini cap masa guna — tanpa menyentuh updated_at rekod lain.
        ApiKey::withoutGlobalScope('tenant')->whereKey($kunci->id)->update(['last_used_at' => now()]);

        try {
            return $next($request);
        } finally {
            $ctx->clear();
        }
    }

    private function tolak(string $mesej, int $status = 401)
    {
        return response()->json([
            'error' => [
                'message' => $mesej,
                'type' => 'invalid_api_key',
                'code' => 'invalid_api_key',
            ],
        ], $status);
    }
}
