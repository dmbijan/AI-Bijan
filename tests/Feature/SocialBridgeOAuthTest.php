<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Modules\SocialBridge\Jobs\RefreshSocialTokens;
use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Services\OAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-251b: OAuth one-click connect for Meta (Facebook + Instagram) and TikTok.
 *
 * Covers: start URL contents, token exchange → account upsert for the right
 * tenant, single-use/unknown state rejection, cross-tenant isolation,
 * TikTok path, unconfigured credentials (503, no HTTP), refresh job,
 * and guest denial.
 */
class SocialBridgeOAuthTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected int $tenantId;

    protected int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth');
        $this->setUpAkses();

        config([
            'services.meta.client_id' => 'meta-app-id',
            'services.meta.client_secret' => 'meta-secret',
            'services.meta.redirect_uri' => 'https://ai.bijan.my/api/v1/social-bridge/oauth/facebook/callback',
            'services.meta.facebook_redirect_uri' => 'https://ai.bijan.my/api/v1/social-bridge/oauth/facebook/callback',
            'services.meta.instagram_redirect_uri' => 'https://ai.bijan.my/api/v1/social-bridge/oauth/instagram/callback',
            'services.meta.graph_version' => 'v21.0',
            'services.tiktok.client_key' => 'tt-key',
            'services.tiktok.client_secret' => 'tt-secret',
            'services.tiktok.redirect_uri' => 'https://ai.bijan.my/api/v1/social-bridge/oauth/tiktok/callback',
        ]);
    }

    protected function tearDown(): void
    {
        RateLimiter::clear('auth');
        parent::tearDown();
    }

    private function pemilik(): array
    {
        if (isset($this->tenantId)) {
            $tenant = Tenant::find($this->tenantId);

            return [User::find($this->userId), $tenant];
        }

        [$user, $tenant] = $this->daftar('oauth@ujian.test', 'Syarikat OAuth');
        $this->userId = $user->id;
        $this->tenantId = $tenant->id;
        $this->dalamTenant($tenant);

        return [$user, $tenant];
    }

    /** Minta URL mula dan pulangkan [url, state]. */
    private function mulaUrl(string $platform = 'instagram'): array
    {
        [$user, $tenant] = $this->pemilik();

        $res = $this->sebagai($user, $tenant)
            ->getJson("/api/v1/social-bridge/oauth/{$platform}/start")
            ->assertOk();

        $url = $res->json('url');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        return [$url, $q['state'] ?? null];
    }

    private function metaFake(): void
    {
        Http::fake([
            'graph.facebook.com/v21.0/oauth/access_token*' => Http::sequence()
                ->push(['access_token' => 'short-user-token'], 200)
                ->push(['access_token' => 'long-user-token'], 200),
            'graph.facebook.com/v21.0/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => 'page-111',
                        'name' => 'Bijan Studio',
                        'access_token' => 'page-token-111',
                        'instagram_business_account' => ['id' => 'ig-999', 'username' => 'bijanstudio'],
                    ],
                ],
            ], 200),
        ]);
    }

    // -------------------------------------------------------------------
    // Start
    // -------------------------------------------------------------------

    public function test_start_meta_memulangkan_url_dengan_client_id_redirect_state_dan_scope(): void
    {
        $this->pemilik();
        [$user, $tenant] = [User::find($this->userId), Tenant::find($this->tenantId)];

        $res = $this->sebagai($user, $tenant)
            ->getJson('/api/v1/social-bridge/oauth/instagram/start')
            ->assertOk();

        $url = $res->json('url');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith('https://www.facebook.com/v21.0/dialog/oauth', $url);
        $this->assertSame('meta-app-id', $q['client_id']);
        // Instagram start must send the Instagram callback URI, not Facebook's.
        $this->assertSame('https://ai.bijan.my/api/v1/social-bridge/oauth/instagram/callback', $q['redirect_uri']);
        $this->assertNotEmpty($q['state']);
        $this->assertSame('code', $q['response_type']);
        $this->assertStringContainsString('pages_show_list', $q['scope']);
        $this->assertStringContainsString('instagram_content_publish', $q['scope']);
        $this->assertStringContainsString('business_management', $q['scope']);
        $this->assertNotNull(Cache::get('oauth:'.$q['state']));
    }

    public function test_start_tiktok_memulangkan_url_dengan_client_key_dan_scope(): void
    {
        $this->pemilik();
        $user = User::find($this->userId);
        $tenant = Tenant::find($this->tenantId);

        $res = $this->sebagai($user, $tenant)
            ->getJson('/api/v1/social-bridge/oauth/tiktok/start')
            ->assertOk();

        $url = $res->json('url');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith('https://www.tiktok.com/v2/auth/authorize/', $url);
        $this->assertSame('tt-key', $q['client_key']);
        $this->assertStringContainsString('video.publish', $q['scope']);
        $this->assertSame('code', $q['response_type']);
        $this->assertNotEmpty($q['state']);
    }

    public function test_start_platform_tak_disokong_ditolak(): void
    {
        $this->pemilik();
        $user = User::find($this->userId);
        $tenant = Tenant::find($this->tenantId);

        $this->sebagai($user, $tenant)
            ->getJson('/api/v1/social-bridge/oauth/linkedin/start')
            ->assertStatus(422);
    }

    public function test_start_tanpa_kredensial_pulang_503_tanpa_panggilan_http(): void
    {
        Http::fake();
        config(['services.meta.client_id' => null, 'services.meta.client_secret' => null]);

        $this->pemilik();
        $user = User::find($this->userId);
        $tenant = Tenant::find($this->tenantId);

        $res = $this->sebagai($user, $tenant)
            ->getJson('/api/v1/social-bridge/oauth/facebook/start')
            ->assertStatus(503);

        $this->assertStringContainsString('not configured', (string) $res->json('message'));
        $this->assertSame(['configured' => false], $res->json('meta'));
        Http::assertNothingSent();
    }

    public function test_tetamu_tidak_boleh_panggil_start(): void
    {
        $this->getJson('/api/v1/social-bridge/oauth/instagram/start')->assertUnauthorized();
    }

    // -------------------------------------------------------------------
    // Callback — Meta
    // -------------------------------------------------------------------

    public function test_callback_meta_mencipta_facebook_dan_instagram_untuk_tenant_betul(): void
    {
        [, $state] = $this->mulaUrl('instagram');
        $this->metaFake();

        $res = $this->get("/api/v1/social-bridge/oauth/instagram/callback?code=abc&state={$state}");

        $res->assertRedirect();
        $this->assertStringContainsString('connected=instagram', (string) $res->headers->get('Location'));

        $this->dalamTenant(Tenant::find($this->tenantId));
        $fb = SocialAccount::where('platform', 'facebook')->firstOrFail();
        $ig = SocialAccount::where('platform', 'instagram')->firstOrFail();

        $this->assertSame($this->tenantId, $fb->tenant_id);
        $this->assertSame($this->tenantId, $ig->tenant_id);
        $this->assertSame('page-111', $fb->external_id);
        $this->assertSame('Bijan Studio', $fb->account_name);
        $this->assertSame('page-token-111', $fb->access_token);
        $this->assertSame('ig-999', $ig->external_id);
        $this->assertSame('@bijanstudio', $ig->handle);
        $this->assertSame('page-token-111', $ig->access_token);
        $this->assertSame('page-111', $ig->settings['page_id'] ?? null);
    }

    public function test_state_digunakan_sekali_sahaja(): void
    {
        [, $state] = $this->mulaUrl('facebook');
        $this->metaFake();

        $this->get("/api/v1/social-bridge/oauth/facebook/callback?code=abc&state={$state}")
            ->assertRedirect();

        $this->dalamTenant(Tenant::find($this->tenantId));
        $this->assertNotNull(SocialAccount::where('platform', 'facebook')->first());
        $jumlah = SocialAccount::count();

        // Cubaan ulang state yang sama.
        $res = $this->get("/api/v1/social-bridge/oauth/facebook/callback?code=abc&state={$state}");
        $res->assertRedirect();
        $this->assertStringContainsString('oauth_error=invalid_state', (string) $res->headers->get('Location'));

        $this->dalamTenant(Tenant::find($this->tenantId));
        $this->assertSame($jumlah, SocialAccount::count());
    }

    public function test_state_tidak_dikenali_ditolak_tanpa_akaun(): void
    {
        $this->pemilik();
        Http::fake();

        $res = $this->get('/api/v1/social-bridge/oauth/facebook/callback?code=abc&state=made-up');

        $res->assertRedirect();
        $this->assertStringContainsString('oauth_error=invalid_state', (string) $res->headers->get('Location'));
        $this->dalamTenant(Tenant::find($this->tenantId));
        $this->assertSame(0, SocialAccount::count());
        Http::assertNothingSent();
    }

    public function test_state_luput_ditolak(): void
    {
        [, $state] = $this->mulaUrl('facebook');
        Cache::forget('oauth:'.$state);
        Http::fake();

        $res = $this->get("/api/v1/social-bridge/oauth/facebook/callback?code=abc&state={$state}");
        $this->assertStringContainsString('oauth_error=invalid_state', (string) $res->headers->get('Location'));
        $this->dalamTenant(Tenant::find($this->tenantId));
        $this->assertSame(0, SocialAccount::count());
    }

    public function test_state_tenant_a_tidak_boleh_menulis_tenant_b(): void
    {
        // Tenant A memulakan sambungan.
        [, $state] = $this->mulaUrl('facebook');
        $tenantA = $this->tenantId;
        $this->metaFake();

        // Tukar kepada tenant B dalam request baharu (callback tetap awam).
        [$userB, $tenantB] = $this->daftar('b@ujian.test', 'Syarikat B');
        $this->sebagai($userB, $tenantB);

        $this->get("/api/v1/social-bridge/oauth/facebook/callback?code=abc&state={$state}")
            ->assertRedirect();

        // Akaun mesti milik tenant A, bukan tenant B.
        $this->dalamTenant(Tenant::find($tenantA));
        $this->assertGreaterThan(0, SocialAccount::where('platform', 'facebook')->count());

        $this->dalamTenant(Tenant::find($tenantB->id));
        $this->assertSame(0, SocialAccount::count());
    }

    // -------------------------------------------------------------------
    // Callback — TikTok
    // -------------------------------------------------------------------

    public function test_callback_tiktok_mencipta_satu_akaun(): void
    {
        [, $state] = $this->mulaUrl('tiktok');

        Http::fake([
            'open.tiktokapis.com/v2/oauth/token/' => Http::response([
                'access_token' => 'tt-access',
                'refresh_token' => 'tt-refresh',
                'open_id' => 'open-123',
                'expires_in' => 86400,
                'refresh_expires_in' => 31536000,
                'scope' => 'user.info.basic,video.publish,video.upload',
            ], 200),
            'open.tiktokapis.com/v2/user/info/*' => Http::response([
                'data' => ['user' => ['open_id' => 'open-123', 'display_name' => 'Bijan TT', 'username' => 'bijantt']],
            ], 200),
        ]);

        $res = $this->get("/api/v1/social-bridge/oauth/tiktok/callback?code=tt-code&state={$state}");

        $res->assertRedirect();
        $this->assertStringContainsString('connected=tiktok', (string) $res->headers->get('Location'));

        $this->dalamTenant(Tenant::find($this->tenantId));
        $akaun = SocialAccount::where('platform', 'tiktok')->get();
        $this->assertCount(1, $akaun);
        $this->assertSame($this->tenantId, $akaun[0]->tenant_id);
        $this->assertSame('open-123', $akaun[0]->external_id);
        $this->assertSame('Bijan TT', $akaun[0]->account_name);
        $this->assertSame('@bijantt', $akaun[0]->handle);
        $this->assertSame('tt-refresh', $akaun[0]->refresh_token);
        $this->assertNotNull($akaun[0]->token_expires_at);
        $this->assertContains('video.publish', $akaun[0]->scopes);
    }

    public function test_reconnect_tidak_mencipta_duplikat(): void
    {
        // Sambung dua kali dengan akaun pembekal yang sama.
        [, $state1] = $this->mulaUrl('facebook');
        $this->metaFake();
        $this->get("/api/v1/social-bridge/oauth/facebook/callback?code=abc&state={$state1}")->assertRedirect();

        [, $state2] = $this->mulaUrl('facebook');
        $this->metaFake();
        $this->get("/api/v1/social-bridge/oauth/facebook/callback?code=abc&state={$state2}")->assertRedirect();

        $this->dalamTenant(Tenant::find($this->tenantId));
        $this->assertSame(1, SocialAccount::where('platform', 'facebook')->count());
        $this->assertSame(1, SocialAccount::where('platform', 'instagram')->count());
    }

    public function test_callback_tanpa_kredensial_redirect_ralat_tanpa_panggilan_http(): void
    {
        [, $state] = $this->mulaUrl('facebook');
        config(['services.meta.client_id' => null]);
        Http::fake();

        $res = $this->get("/api/v1/social-bridge/oauth/facebook/callback?code=abc&state={$state}");
        $this->assertStringContainsString('oauth_error=not_configured', (string) $res->headers->get('Location'));
        Http::assertNothingSent();
    }

    public function test_error_pembekal_dipetakan_tanpa_mendedah_teks_mentah(): void
    {
        $res = $this->get('/api/v1/social-bridge/oauth/facebook/callback?error=access_denied&error_description=sensitive+detail');

        $res->assertRedirect();
        $lokasi = (string) $res->headers->get('Location');
        $this->assertStringContainsString('oauth_error=denied', $lokasi);
        $this->assertStringNotContainsString('sensitive', $lokasi);
    }

    // -------------------------------------------------------------------
    // Refresh job
    // -------------------------------------------------------------------

    public function test_job_segar_menggunakan_endpoint_refresh_tiktok(): void
    {
        $this->pemilik();
        $tenant = Tenant::find($this->tenantId);

        $akaun = SocialAccount::create([
            'platform' => 'tiktok',
            'account_name' => 'TikTok Lama',
            'external_id' => 'open-999',
            'access_token' => 'old-access',
            'refresh_token' => 'old-refresh',
            'token_expires_at' => now()->addDays(2),
            'status' => SocialAccount::STATUS_ACTIVE,
        ]);

        Http::fake([
            'open.tiktokapis.com/v2/oauth/token/' => Http::response([
                'access_token' => 'new-access',
                'refresh_token' => 'new-refresh',
                'expires_in' => 86400,
                'scope' => 'user.info.basic,video.publish',
            ], 200),
        ]);

        (new RefreshSocialTokens)->handle(app(OAuthService::class));

        $akaun->refresh();
        $this->assertSame('new-access', $akaun->access_token);
        $this->assertSame('new-refresh', $akaun->refresh_token);
        $this->assertTrue($akaun->token_expires_at->isFuture());

        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/v2/oauth/token/')
            && $r['grant_type'] === 'refresh_token'
            && $r['refresh_token'] === 'old-refresh');
    }

    public function test_job_langkau_akaun_yang_belum_hampir_luput(): void
    {
        $this->pemilik();

        SocialAccount::create([
            'platform' => 'tiktok',
            'account_name' => 'TikTok Jauh',
            'external_id' => 'open-888',
            'access_token' => 'still-good',
            'refresh_token' => 'r',
            'token_expires_at' => now()->addDays(30),
            'status' => SocialAccount::STATUS_ACTIVE,
        ]);

        Http::fake();

        (new RefreshSocialTokens)->handle(app(OAuthService::class));

        Http::assertNothingSent();
        $this->dalamTenant(Tenant::find($this->tenantId));
        $this->assertSame('still-good', SocialAccount::where('platform', 'tiktok')->first()->access_token);
    }

    // -------------------------------------------------------------------
    // OAuth availability on the accounts endpoint
    // -------------------------------------------------------------------

    public function test_senarai_akaun_menyertakan_status_oauth(): void
    {
        $this->pemilik();
        $user = User::find($this->userId);
        $tenant = Tenant::find($this->tenantId);

        config(['services.tiktok.client_key' => null]);

        $res = $this->sebagai($user, $tenant)
            ->getJson('/api/v1/social-bridge/accounts')
            ->assertOk();

        $this->assertTrue($res->json('meta.oauth.facebook'));
        $this->assertTrue($res->json('meta.oauth.instagram'));
        $this->assertFalse($res->json('meta.oauth.tiktok'));
    }
}
