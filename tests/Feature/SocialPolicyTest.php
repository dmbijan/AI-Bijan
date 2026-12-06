<?php

namespace Tests\Feature;

use App\Models\TenantModule;
use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPost;
use App\Modules\SocialBridge\Models\SocialPostTarget;
use App\Modules\SocialBridge\Services\SocialBridgeService;
use App\Modules\SocialBridge\Services\SocialPolicyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/** T-248 Fasa 5: polisi sosial dikawal pelanggan, henti kecemasan mengatasi. */
class SocialPolicyTest extends TestCase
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

    private function catatan($tenant): SocialPost
    {
        $this->dalamTenant($tenant);
        $post = SocialPost::create([
            'uuid' => 'sp-'.uniqid(), 'title' => 'Ujian polisi', 'body' => 'Kandungan selamat.', 'type' => 'text', 'status' => SocialPost::STATUS_DRAFT,
        ]);
        $akaun = SocialAccount::create([
            'platform' => 'facebook', 'account_name' => 'FB', 'handle' => '@fb', 'external_id' => 'me',
            'access_token' => 'tok', 'status' => SocialAccount::STATUS_ACTIVE,
        ]);
        SocialPostTarget::create([
            'social_post_id' => $post->id, 'social_account_id' => $akaun->id,
            'platform' => 'facebook', 'status' => SocialPostTarget::STATUS_PENDING, 'content' => 'Kandungan selamat.',
        ]);

        return $post;
    }

    public function test_lalai_konservatif_kelulusan_wajib(): void
    {
        [, $tenant] = $this->daftar('polisi@ujian.test', 'Syarikat Polisi');
        $this->dalamTenant($tenant);

        $p = app(SocialPolicyService::class)->semasa();

        $this->assertFalse($p['autonomous']);
        $this->assertTrue($p['require_approval']);
        $this->assertFalse($p['emergency_stop']);
        $this->assertSame('draft', $p['autonomy_level']);
    }

    public function test_simpan_polisi_disanitasi(): void
    {
        [, $tenant] = $this->daftar('simpan@ujian.test', 'Syarikat Simpan');
        $this->dalamTenant($tenant);

        $p = app(SocialPolicyService::class)->simpan([
            'autonomous' => true,
            'daily_cap' => 9999,
            'platforms' => ['facebook', 'myspace'],
            'posting_hours' => ['start' => 22, 'end' => 6],
            'language' => 'klingon',
        ]);

        $this->assertTrue($p['autonomous']);
        $this->assertSame(100, $p['daily_cap']);
        $this->assertSame(['facebook'], $p['platforms']);
        $this->assertSame(22, $p['posting_hours']['start']);
        $this->assertSame(23, $p['posting_hours']['end']);
        $this->assertSame('ms', $p['language']);
    }

    public function test_henti_kecemasan_sekat_semua_siaran(): void
    {
        [, $tenant] = $this->daftar('stop@ujian.test', 'Syarikat Stop');
        $post = $this->catatan($tenant);
        app(SocialPolicyService::class)->simpan(['emergency_stop' => true]);
        Http::fake(['*' => Http::response(['id' => '1'], 200)]);

        $hasil = app(SocialBridgeService::class)->siarkan($post);

        $this->assertSame(0, $hasil['berjaya']);
        $this->assertSame('blocked', $hasil['butiran'][0]['status']);
        $this->assertSame(SocialPostTarget::STATUS_PENDING, $post->sasaran()->first()->status);
        Http::assertNothingSent();
    }

    public function test_topik_terlarang_disekat(): void
    {
        [, $tenant] = $this->daftar('topik@ujian.test', 'Syarikat Topik');
        $post = $this->catatan($tenant);
        $post->update(['body' => 'Promosi arak murah malam ini.']);
        app(SocialPolicyService::class)->simpan(['blocked_topics' => ['arak']]);
        Http::fake(['*' => Http::response(['id' => '1'], 200)]);

        $hasil = app(SocialBridgeService::class)->siarkan($post);

        $this->assertSame(0, $hasil['berjaya']);
        $sasaran = $post->sasaran()->first();
        $this->assertSame(SocialPostTarget::STATUS_SKIPPED, $sasaran->status);
        $this->assertStringContainsString('arak', (string) $sasaran->last_error);
        Http::assertNothingSent();
    }

    public function test_penjadual_tidak_siar_tanpa_kelulusan(): void
    {
        [, $tenant] = $this->daftar('kelulusan@ujian.test', 'Syarikat Kelulusan');
        $post = $this->catatan($tenant);
        $post->update(['status' => SocialPost::STATUS_SCHEDULED, 'scheduled_at' => now()->subMinute()]);
        Http::fake(['*' => Http::response(['id' => '1'], 200)]);

        $hasil = app(SocialBridgeService::class)->siarkan($post, dariPenjadual: true);

        $this->assertSame(0, $hasil['berjaya']);
        $this->assertSame('blocked', $hasil['butiran'][0]['status']);
        $this->assertSame(SocialPostTarget::STATUS_PENDING, $post->sasaran()->first()->status);
        $this->assertSame('pending', $post->fresh()->per_platform_overrides['approval']['state'] ?? null);
        Http::assertNothingSent();
    }

    public function test_lepas_diluluskan_penjadual_boleh_siar(): void
    {
        [, $tenant] = $this->daftar('lulus@ujian.test', 'Syarikat Lulus');
        $post = $this->catatan($tenant);
        $post->update(['status' => SocialPost::STATUS_SCHEDULED, 'scheduled_at' => now()->subMinute()]);
        Http::fake(['*' => Http::response(['id' => '9'], 200)]);

        $post->update(['per_platform_overrides' => ['approval' => [
            'state' => 'approved', 'approved_by' => 1, 'approved_at' => now()->toIso8601String(),
        ]]]);

        $hasil = app(SocialBridgeService::class)->siarkan($post->fresh(), dariPenjadual: true);

        $this->assertSame(1, $hasil['berjaya']);
        $this->assertSame(SocialPostTarget::STATUS_PUBLISHED, $post->sasaran()->first()->status);
    }

    public function test_siaran_manual_pengguna_tidak_perlu_kelulusan(): void
    {
        [, $tenant] = $this->daftar('manual@ujian.test', 'Syarikat Manual');
        $post = $this->catatan($tenant);
        Http::fake(['*' => Http::response(['id' => '7'], 200)]);

        $hasil = app(SocialBridgeService::class)->siarkan($post);

        $this->assertSame(1, $hasil['berjaya']);
    }

    public function test_laluan_senarai_kelulusan(): void
    {
        [$owner, $tenant] = $this->daftar('antre@ujian.test', 'Syarikat Antre');
        $this->sebagai($owner, $tenant);
        $post = $this->catatan($tenant);
        $post->update(['status' => SocialPost::STATUS_SCHEDULED, 'scheduled_at' => now()->addHour()]);

        $this->getJson('/api/v1/social-bridge/approvals')->assertOk()
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.id', $post->id);

        $this->postJson("/api/v1/social-bridge/posts/{$post->id}/approve")->assertOk()
            ->assertJsonPath('data.per_platform_overrides.approval.state', 'approved');

        $this->getJson('/api/v1/social-bridge/approvals')->assertOk()
            ->assertJsonPath('meta.count', 0);
    }

    public function test_laluan_polisi_pulangkan_lalai_dan_simpan(): void
    {
        [$owner, $tenant] = $this->daftar('laluan@ujian.test', 'Syarikat Laluan');
        $this->sebagai($owner, $tenant);

        $this->dalamTenant($tenant);
        // Plan percubaan menyegerak semua modul, jadi baris mungkin sudah ada.
        TenantModule::updateOrCreate(
            ['module' => 'social_bridge'],
            ['enabled' => true, 'source' => 'plan', 'enabled_at' => now()]
        );

        $this->getJson('/api/v1/social-bridge/policy')->assertOk()
            ->assertJsonPath('data.require_approval', true)
            ->assertJsonPath('data.emergency_stop', false);

        $this->putJson('/api/v1/social-bridge/policy', ['emergency_stop' => true, 'daily_cap' => 3])
            ->assertOk()
            ->assertJsonPath('data.emergency_stop', true)
            ->assertJsonPath('data.daily_cap', 3);
    }
}
