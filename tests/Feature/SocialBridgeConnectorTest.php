<?php

namespace Tests\Feature;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPost;
use App\Modules\SocialBridge\Models\SocialPostTarget;
use App\Modules\SocialBridge\Services\SocialBridgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-248 Fasa 5: siar melalui penyambung sebenar — `published` hanya bila
 * platform memulangkan id; kegagalan platform direkod dengan sebab sebenar.
 */
class SocialBridgeConnectorTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth');
        $this->setUpAkses();
    }

    protected function tearDown(): void
    {
        // Jangan tinggalkan had kadar 'auth' untuk kelas ujian seterusnya.
        RateLimiter::clear('auth');
        parent::tearDown();
    }

    private function sedia(array $platforms): array
    {
        [$user, $tenant] = $this->daftar('sos@ujian.test', 'Syarikat Sos');
        $this->dalamTenant($tenant);

        $post = SocialPost::create([
            'uuid' => 'sp-'.uniqid(),
            'title' => 'Ujian siaran',
            'body' => 'Kandungan ujian siaran.',
            'type' => 'text',
            'status' => SocialPost::STATUS_DRAFT,
        ]);

        foreach ($platforms as $platform) {
            $akaun = SocialAccount::create([
                'platform' => $platform,
                'account_name' => "Akaun {$platform}",
                'handle' => '@ujian',
                'external_id' => 'ext-123',
                'access_token' => 'token-'.$platform,
                'status' => SocialAccount::STATUS_ACTIVE,
            ]);

            SocialPostTarget::create([
                'social_post_id' => $post->id,
                'social_account_id' => $akaun->id,
                'platform' => $platform,
                'status' => SocialPostTarget::STATUS_PENDING,
                'content' => 'Kandungan ujian siaran.',
            ]);
        }

        return [$tenant, $post];
    }

    public function test_facebook_berjaya_ditanda_published_dengan_id_sebenar(): void
    {
        [, $post] = $this->sedia(['facebook']);
        Http::fake(['graph.facebook.com/*' => Http::response(['id' => '123_456'], 200)]);

        $hasil = app(SocialBridgeService::class)->siarkan($post);

        $this->assertSame(1, $hasil['berjaya']);
        $sasaran = $post->sasaran()->first();
        $this->assertSame(SocialPostTarget::STATUS_PUBLISHED, $sasaran->status);
        $this->assertSame('123_456', $sasaran->external_post_id);
        $this->assertStringContainsString('facebook.com', (string) $sasaran->external_url);
        $this->assertSame(SocialPost::STATUS_PUBLISHED, $post->fresh()->status);
    }

    public function test_platform_tolak_ditanda_failed_dengan_sebab_platform(): void
    {
        [, $post] = $this->sedia(['x']);
        Http::fake(['api.x.com/*' => Http::response([
            'title' => 'Unauthorized',
            'detail' => 'Invalid or expired token',
        ], 401)]);

        $hasil = app(SocialBridgeService::class)->siarkan($post);

        $this->assertSame(0, $hasil['berjaya']);
        $this->assertSame(1, $hasil['gagal']);
        $sasaran = $post->sasaran()->first();
        $this->assertSame(SocialPostTarget::STATUS_FAILED, $sasaran->status);
        $this->assertStringContainsString('Invalid or expired token', (string) $sasaran->last_error);
        $this->assertNull($sasaran->external_post_id);
        $this->assertSame(SocialPost::STATUS_FAILED, $post->fresh()->status);
    }

    public function test_akaun_tiada_token_tidak_disiar_palsu(): void
    {
        [$tenant, $post] = $this->sedia(['x']);
        SocialAccount::where('tenant_id', $tenant->id)->update(['access_token' => null]);

        $hasil = app(SocialBridgeService::class)->siarkan($post);

        $this->assertSame(0, $hasil['berjaya']);
        $this->assertSame(SocialPostTarget::STATUS_FAILED, $post->sasaran()->first()->status);
    }

    public function test_bluesky_dua_langkah_sesi_dan_rekod(): void
    {
        [, $post] = $this->sedia(['bluesky']);
        Http::fake([
            'bsky.social/xrpc/com.atproto.server.createSession' => Http::response(['accessJwt' => 'jwt', 'did' => 'did:plc:abc'], 200),
            'bsky.social/xrpc/com.atproto.repo.createRecord' => Http::response(['uri' => 'at://did:plc:abc/app.bsky.feed.post/3kabc'], 200),
        ]);

        $hasil = app(SocialBridgeService::class)->siarkan($post);

        $this->assertSame(1, $hasil['berjaya']);
        $sasaran = $post->sasaran()->first();
        $this->assertSame(SocialPostTarget::STATUS_PUBLISHED, $sasaran->status);
        $this->assertSame('https://bsky.app/profile/@ujian/post/3kabc', $sasaran->external_url);
    }
}
