<?php

namespace App\Modules\SocialBridge\Services;

use App\Models\Tenant;
use App\Modules\SocialBridge\Models\SocialAccount;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * OAuthService — one-click connect for Meta (Facebook + Instagram) and TikTok.
 *
 * Credentials live in config/services.php (env only). The flow:
 *   1. `urlMula()` returns the provider authorize URL and stores a signed,
 *      single-use `state` in cache (tenant + user + platform, 15 min TTL).
 *   2. The provider redirects back to the public callback, which calls
 *      `tukar()`: the state is consumed atomically (`Cache::pull`), the code
 *      is exchanged for a token, and accounts are upserted for THAT tenant.
 *
 * Tenant isolation: `tukar()` runs the writes inside `TenantContext::runAs()`
 * using the tenant recorded in the state — never a tenant supplied by the
 * browser. A state minted by tenant A can therefore never write tenant B.
 *
 * Meta note: page access tokens are obtained through `me/accounts` and are
 * long-lived (the short-lived user token is first traded for a long-lived one).
 * They have no refresh token; a broken connection needs a Reconnect, which
 * `segarkan()` reports as `false`.
 */
class OAuthService
{
    public const PLATFORMS = ['instagram', 'facebook', 'tiktok'];

    private const CACHE_PREFIX = 'oauth:';

    private const TTL_MINUTES = 15;

    /** Platform yang menggunakan app Meta yang sama. */
    private const META_PLATFORMS = ['instagram', 'facebook'];

    public static function platformDisokong(): array
    {
        return self::PLATFORMS;
    }

    /**
     * Redirect URI bagi platform. Meta menggunakan app yang sama untuk Facebook
     * dan Instagram; URI yang didaftarkan di app Meta mesti tepat, jadi setiap
     * platform mempunyai URI callback-nya sendiri (elak callback IG dihantar ke
     * laluan facebook dan ditolak kerana platform tidak sepadan).
     */
    public function redirectUri(string $platform): ?string
    {
        if (in_array($platform, self::META_PLATFORMS, true)) {
            return config("services.meta.{$platform}_redirect_uri")
                ?: config('services.meta.redirect_uri');
        }

        if ($platform === 'tiktok') {
            return config('services.tiktok.redirect_uri');
        }

        return null;
    }

    /** Adakah kredensial OAuth untuk platform ini sudah ditetapkan dalam .env? */
    public function dikonfigurasi(string $platform): bool
    {
        if (in_array($platform, self::META_PLATFORMS, true)) {
            return filled(config('services.meta.client_id'))
                && filled(config('services.meta.client_secret'))
                && filled($this->redirectUri($platform));
        }

        if ($platform === 'tiktok') {
            return filled(config('services.tiktok.client_key'))
                && filled(config('services.tiktok.client_secret'))
                && filled($this->redirectUri('tiktok'));
        }

        return false;
    }

    /**
     * Bina URL kebenaran pembekal + simpan state sekali guna.
     *
     * @param  string|null  $redirect  Laluan dalaman untuk kembali selepas callback.
     */
    public function urlMula(string $platform, int $tenantId, int $userId, ?string $redirect = null): string
    {
        $state = Str::random(48);

        Cache::put(self::CACHE_PREFIX.$state, [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'platform' => $platform,
            'redirect' => $this->laluanSelamat($redirect),
        ], now()->addMinutes(self::TTL_MINUTES));

        if (in_array($platform, self::META_PLATFORMS, true)) {
            return config('services.meta.authorize_url').'?'.http_build_query([
                'client_id' => config('services.meta.client_id'),
                'redirect_uri' => $this->redirectUri($platform),
                'state' => $state,
                'scope' => implode(',', (array) config('services.meta.scopes', [])),
                'response_type' => 'code',
            ]);
        }

        return config('services.tiktok.authorize_url').'?'.http_build_query([
            'client_key' => config('services.tiktok.client_key'),
            'redirect_uri' => config('services.tiktok.redirect_uri'),
            'state' => $state,
            'scope' => implode(',', (array) config('services.tiktok.scopes', [])),
            'response_type' => 'code',
        ]);
    }

    /**
     * Sahkan + gunakan state, tukar kod dengan token, dan simpan akaun.
     *
     * @return array{ok: bool, kod: string, redirect?: string, akaun: int, tenant_id?: int}
     *                                                                                      `kod` ialah kunci ralat selamat dipaparkan (bukan mesej pembekal mentah).
     */
    public function tukar(string $platform, string $code, string $state): array
    {
        if ($state === '' || ! in_array($platform, self::PLATFORMS, true)) {
            return $this->gagal('invalid_state');
        }

        // Pull = sekali guna: cubaan ulang atau state luput akan dapat null.
        $data = Cache::pull(self::CACHE_PREFIX.$state);

        if (! is_array($data) || ($data['platform'] ?? null) !== $platform) {
            return $this->gagal('invalid_state');
        }

        if ($code === '') {
            return $this->gagal('missing_code');
        }

        $tenant = Tenant::find((int) ($data['tenant_id'] ?? 0));

        if (! $tenant || ! $tenant->isUsable()) {
            return $this->gagal('invalid_state');
        }

        if (! $this->dikonfigurasi($platform)) {
            return $this->gagal('not_configured');
        }

        try {
            $akaun = app(TenantContext::class)->runAs($tenant, function () use ($platform, $code) {
                return in_array($platform, self::META_PLATFORMS, true)
                    ? $this->tukarMeta($platform, $code)
                    : $this->tukarTikTok($code);
            });
        } catch (Throwable $e) {
            // Jangan log token; hanya mesej ralat generik.
            Log::warning('SocialBridge OAuth tukar gagal', ['platform' => $platform, 'error' => $e->getMessage()]);

            return $this->gagal('exchange_failed');
        }

        if ($akaun < 1) {
            return $this->gagal('no_accounts');
        }

        return [
            'ok' => true,
            'kod' => 'ok',
            'redirect' => $data['redirect'] ?? null,
            'akaun' => $akaun,
            'tenant_id' => $tenant->id,
        ];
    }

    /**
     * Segarkan token akaun. Pulang false (dengan log, tidak baling) bila
     * pembekal tiada laluan segar atau kredensial tidak lengkap.
     */
    public function segarkan(SocialAccount $akaun): bool
    {
        try {
            if ($akaun->platform === 'tiktok') {
                return $this->segarkanTikTok($akaun);
            }

            if (in_array($akaun->platform, self::META_PLATFORMS, true)) {
                // Page token Meta tidak mempunyai refresh token — perlu Reconnect.
                Log::info('SocialBridge: token Meta tiada refresh; sambung semula diperlukan', [
                    'account_id' => $akaun->id,
                    'platform' => $akaun->platform,
                ]);

                return false;
            }

            Log::info('SocialBridge: platform tiada laluan segar', ['platform' => $akaun->platform]);

            return false;
        } catch (Throwable $e) {
            Log::warning('SocialBridge segar token gagal', [
                'account_id' => $akaun->id,
                'platform' => $akaun->platform,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    // ===============================================================
    // Meta (Facebook + Instagram)
    // ===============================================================

    /** @return int bilangan akaun disimpan */
    private function tukarMeta(string $platform, string $code): int
    {
        $versi = config('services.meta.graph_version', 'v21.0');
        $asas = "https://graph.facebook.com/{$versi}";

        $token = $this->http()->asForm()->post("{$asas}/oauth/access_token", [
            'client_id' => config('services.meta.client_id'),
            'client_secret' => config('services.meta.client_secret'),
            'redirect_uri' => $this->redirectUri($platform),
            'code' => $code,
        ]);

        if ($token->failed() || ! $token->json('access_token')) {
            Log::warning('SocialBridge OAuth: Meta token exchange gagal', ['status' => $token->status()]);

            return 0;
        }

        $userToken = (string) $token->json('access_token');

        // Tukar token pendek (2 jam) kepada token panjang (60 hari) supaya page
        // token yang diperoleh daripada `me/accounts` kekal lama.
        $panjang = $this->http()->get("{$asas}/oauth/access_token", [
            'grant_type' => 'fb_exchange_token',
            'client_id' => config('services.meta.client_id'),
            'client_secret' => config('services.meta.client_secret'),
            'fb_exchange_token' => $userToken,
        ]);

        if (! $panjang->failed() && $panjang->json('access_token')) {
            $userToken = (string) $panjang->json('access_token');
        }

        $halaman = $this->http()->get("{$asas}/me/accounts", [
            'fields' => 'id,name,access_token,instagram_business_account{id,username}',
            'access_token' => $userToken,
        ]);

        if ($halaman->failed() || ! is_array($halaman->json('data'))) {
            Log::warning('SocialBridge OAuth: Meta me/accounts gagal', ['status' => $halaman->status()]);

            return 0;
        }

        $scopes = (array) config('services.meta.scopes', []);
        $disimpan = 0;

        foreach ($halaman->json('data') as $page) {
            $pageId = (string) ($page['id'] ?? '');
            $pageToken = (string) ($page['access_token'] ?? $userToken);

            if ($pageId === '') {
                continue;
            }

            $this->simpanAkaun('facebook', [
                'external_id' => $pageId,
                'account_name' => (string) ($page['name'] ?? 'Facebook Page'),
                'access_token' => $pageToken,
                'scopes' => $scopes,
                'settings' => ['page_id' => $pageId],
            ]);
            $disimpan++;

            $ig = $page['instagram_business_account'] ?? null;

            if (is_array($ig) && ! empty($ig['id'])) {
                $this->simpanAkaun('instagram', [
                    'external_id' => (string) $ig['id'],
                    'account_name' => (string) ($ig['username'] ?? $page['name'] ?? 'Instagram'),
                    'handle' => isset($ig['username']) ? '@'.$ig['username'] : null,
                    'access_token' => $pageToken,
                    'scopes' => $scopes,
                    'settings' => ['page_id' => $pageId],
                ]);
                $disimpan++;
            }
        }

        // Jika pengguna memilih Instagram tetapi tidak ada akaun IG bisnes
        // yang dipautkan, tiada baris IG — callback melaporkan no_accounts.
        return $disimpan;
    }

    // ===============================================================
    // TikTok
    // ===============================================================

    private function tukarTikTok(string $code): int
    {
        $token = $this->http()->asForm()->post(config('services.tiktok.token_url'), [
            'client_key' => config('services.tiktok.client_key'),
            'client_secret' => config('services.tiktok.client_secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => config('services.tiktok.redirect_uri'),
        ]);

        if ($token->failed() || ! $token->json('access_token')) {
            Log::warning('SocialBridge OAuth: TikTok token exchange gagal', ['status' => $token->status()]);

            return 0;
        }

        $accessToken = (string) $token->json('access_token');
        $openId = (string) $token->json('open_id');

        $profil = $this->http()->withHeaders(['Authorization' => 'Bearer '.$accessToken])
            ->get('https://open.tiktokapis.com/v2/user/info/', ['fields' => 'open_id,display_name,username']);

        $pengguna = $profil->failed() ? [] : (array) ($profil->json('data.user') ?? []);
        $nama = (string) ($pengguna['display_name'] ?? $pengguna['username'] ?? 'TikTok');
        $handle = isset($pengguna['username']) ? '@'.$pengguna['username'] : null;

        $scopeJson = (string) ($token->json('scope') ?? '');
        $scopes = $scopeJson === ''
            ? (array) config('services.tiktok.scopes', [])
            : array_values(array_filter(array_map('trim', explode(',', $scopeJson))));

        $expiresIn = (int) ($token->json('expires_in') ?? 0);

        $this->simpanAkaun('tiktok', [
            'external_id' => $openId !== '' ? $openId : null,
            'account_name' => $nama,
            'handle' => $handle,
            'access_token' => $accessToken,
            'refresh_token' => $token->json('refresh_token'),
            'token_expires_at' => $expiresIn > 0 ? now()->addSeconds($expiresIn) : null,
            'scopes' => $scopes,
            'settings' => [
                'open_id' => $openId,
                'refresh_expires_at' => ($token->json('refresh_expires_in') ?? null),
            ],
        ]);

        return 1;
    }

    private function segarkanTikTok(SocialAccount $akaun): bool
    {
        if (! filled(config('services.tiktok.client_key')) || ! filled($akaun->refresh_token)) {
            Log::info('SocialBridge: TikTok tiada refresh token/kredensial', ['account_id' => $akaun->id]);

            return false;
        }

        $res = $this->http()->asForm()->post(config('services.tiktok.token_url'), [
            'client_key' => config('services.tiktok.client_key'),
            'client_secret' => config('services.tiktok.client_secret'),
            'grant_type' => 'refresh_token',
            'refresh_token' => $akaun->refresh_token,
        ]);

        if ($res->failed() || ! $res->json('access_token')) {
            Log::warning('SocialBridge: TikTok refresh gagal', ['account_id' => $akaun->id, 'status' => $res->status()]);

            return false;
        }

        $expiresIn = (int) ($res->json('expires_in') ?? 0);
        $settings = (array) $akaun->settings;

        if ($res->json('refresh_expires_in') !== null) {
            $settings['refresh_expires_at'] = $res->json('refresh_expires_in');
        }

        $akaun->update([
            'access_token' => (string) $res->json('access_token'),
            'refresh_token' => $res->json('refresh_token') ?: $akaun->refresh_token,
            'token_expires_at' => $expiresIn > 0 ? now()->addSeconds($expiresIn) : null,
            'scopes' => $res->json('scope')
                ? array_values(array_filter(array_map('trim', explode(',', (string) $res->json('scope')))))
                : $akaun->scopes,
            'settings' => $settings,
            'status' => SocialAccount::STATUS_ACTIVE,
        ]);

        return true;
    }

    // ===============================================================
    // Alat kongsi
    // ===============================================================

    /** @param  array<string, mixed>  $data */
    private function simpanAkaun(string $platform, array $data): SocialAccount
    {
        $cari = ['platform' => $platform, 'external_id' => $data['external_id'] ?? null];

        $sedia = $cari['external_id'] === null ? null : SocialAccount::query()->where($cari)->first();
        $settings = array_merge((array) ($sedia->settings ?? []), array_filter((array) ($data['settings'] ?? []), fn ($v) => $v !== null && $v !== ''));

        return SocialAccount::updateOrCreate($cari, array_merge($data, [
            'settings' => $settings,
            'status' => SocialAccount::STATUS_ACTIVE,
        ]));
    }

    private function http(): PendingRequest
    {
        return Http::timeout(20)->retry(1, 300, throw: false);
    }

    private function laluanSelamat(?string $redirect): ?string
    {
        if (! is_string($redirect) || $redirect === '') {
            return null;
        }

        // Hanya laluan dalaman (elak open redirect).
        if (! Str::startsWith($redirect, '/') || Str::startsWith($redirect, '//')) {
            return null;
        }

        return mb_substr($redirect, 0, 500);
    }

    /** @return array{ok: bool, kod: string, akaun: int} */
    private function gagal(string $kod): array
    {
        return ['ok' => false, 'kod' => $kod, 'akaun' => 0];
    }
}
