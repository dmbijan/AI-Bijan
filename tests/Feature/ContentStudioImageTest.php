<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Modules\AIAgents\Services\AgentMemoryManager;
use App\Modules\ContentStudio\Models\ContentPiece;
use App\Modules\ContentStudio\Services\ContentStudioService;
use App\Modules\OpenGenAI\Models\GenAiJob;
use App\Modules\OpenGenAI\Models\GenAiProvider;
use App\Modules\OpenGenAI\Services\GenAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-251a — Content Studio image generation through the platform Replicate
 * provider: real job recording, monthly cap and prompt assembly from the
 * Business Brain.
 *
 * ⚠️ Semua HTTP di-fake. Tiada panggilan Replicate sebenar dan tiada kos
 * sebenar dalam suite ini.
 */
class ContentStudioImageTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected $seed = true;

    protected int $tenantId;

    protected int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAkses();

        [$user, $tenant] = $this->daftar('imej@ujian.test', 'Studio Imej Sdn Bhd');
        $this->userId = $user->id;
        $this->tenantId = $tenant->id;
        $this->dalamTenant($tenant);

        config([
            'open_gen_ai.replicate_api_key' => 'r8_test_platform_key',
            'open_gen_ai.image_model' => 'black-forest-labs/flux-schnell',
            'open_gen_ai.image.monthly_cap' => 200,
            'open_gen_ai.image.cost_rm' => 0.05,
        ]);

        $this->provider();
    }

    private function provider(): GenAiProvider
    {
        return GenAiProvider::withoutGlobalScope('tenant')->where('tenant_id', $this->tenantId)
            ->where('slug', 'replicate-platform')
            ->first()
            ?? GenAiProvider::create([
                'tenant_id' => $this->tenantId,
                'name' => 'Replicate (platform)',
                'slug' => 'replicate-platform',
                'kind' => GenAiProvider::KIND_REPLICATE,
                'api_key' => null,
                'default_model' => config('open_gen_ai.image_model'),
                'is_active' => true,
                'capabilities' => ['image'],
            ]);
    }

    private function piece(array $ganti = []): ContentPiece
    {
        return ContentPiece::create(array_merge([
            'tenant_id' => $this->tenantId,
            'title' => 'Promosi Raya',
            'hook' => 'Raya makin hampir',
            'body' => 'Koleksi baju raya baharu kini tersedia.',
            'status' => ContentPiece::STATUS_DRAFT,
        ], $ganti));
    }

    private function fakeReplicate(): void
    {
        Http::fake([
            'https://api.replicate.com/v1/models/*/predictions' => Http::response([
                'id' => 'pred_ujian_1',
                'status' => 'succeeded',
                'output' => ['https://replicate.delivery/ujian/imej.png'],
                'metrics' => ['predict_time' => 1.2],
            ], 200),
        ]);
    }

    private function profil(array $ubah = []): void
    {
        app(AgentMemoryManager::class)->saveBusinessProfile($this->tenantId, array_merge([
            'business_name' => 'Butik Melati',
            'industry_code' => 'fashion-retail',
            'business_model' => 'retail',
            'products' => ['Baju kurung', 'Baju raya'],
            'tone_pref' => 'mesra',
            'language_pref' => 'ms',
        ], $ubah));
    }

    // -------------------------------------------------------------------
    // Penjanaan berjaya
    // -------------------------------------------------------------------

    public function test_jana_imej_lampir_ke_media_assets_dan_rekod_job(): void
    {
        $this->fakeReplicate();
        $this->profil();

        $piece = $this->piece(['media_assets' => [
            ['type' => 'image', 'url' => 'https://contoh.test/lama.png', 'source' => 'upload'],
        ]]);

        $hasil = app(ContentStudioService::class)->janaImej($this->tenantId, $piece->id, 'ig_post');

        $this->assertTrue($hasil['success'], (string) ($hasil['error'] ?? ''));
        $this->assertSame('https://replicate.delivery/ujian/imej.png', $hasil['url']);
        $this->assertSame(0.05, $hasil['cost_rm']);
        $this->assertSame(199, $hasil['cap_left']);

        $piece->refresh();
        $media = $piece->media_assets;

        $this->assertCount(2, $media, 'Imej baharu mesti ditambah, bukan menimpa yang lama.');
        $this->assertSame('https://contoh.test/lama.png', $media[0]['url']);

        $baharu = $media[1];
        $this->assertSame('image', $baharu['type']);
        $this->assertSame('ai', $baharu['source']);
        $this->assertSame('ig_post', $baharu['format']);
        $this->assertSame('https://replicate.delivery/ujian/imej.png', $baharu['url']);
        $this->assertNotNull($baharu['job_id']);

        $job = GenAiJob::withoutGlobalScope('tenant')->find($baharu['job_id']);
        $this->assertNotNull($job);
        $this->assertSame(GenAiJob::KEMAHRIRAN_IMAGE, $job->capability);
        $this->assertSame('content_image', $job->task_type);
        $this->assertSame(GenAiJob::STATUS_SUCCEEDED, $job->status);
        $this->assertSame(0.05, $job->cost_rm);
        $this->assertSame('https://replicate.delivery/ujian/imej.png', $job->output_url);
    }

    public function test_prompt_mengandungi_nama_perniagaan_daripada_profil(): void
    {
        $this->fakeReplicate();
        $this->profil(['business_name' => 'Butik Melati']);

        $piece = $this->piece();
        $hasil = app(ContentStudioService::class)->janaImej($this->tenantId, $piece->id, 'story');

        $this->assertTrue($hasil['success'], (string) ($hasil['error'] ?? ''));

        $dihantar = collect(Http::recorded())
            ->map(fn ($pair) => $pair[0])
            ->first();

        $this->assertNotNull($dihantar);
        $prompt = (string) ($dihantar->data()['input']['prompt'] ?? '');

        $this->assertStringContainsString('Butik Melati', $prompt);
        $this->assertStringContainsString('Raya makin hampir', $prompt);
        $this->assertStringContainsString('No text rendered in the image', $prompt);
        $this->assertStringContainsString('brand-safe', $prompt);

        // Nisbah format dihantar ke Replicate.
        $this->assertSame('9:16', $dihantar->data()['input']['aspect_ratio'] ?? null);
    }

    public function test_kunci_platform_digunakan_bila_provider_tiada_kunci(): void
    {
        $this->fakeReplicate();
        $this->profil();

        $piece = $this->piece();
        app(ContentStudioService::class)->janaImej($this->tenantId, $piece->id);

        $dihantar = collect(Http::recorded())
            ->map(fn ($pair) => $pair[0])
            ->first();

        $this->assertNotNull($dihantar);
        $this->assertSame(
            'Bearer r8_test_platform_key',
            $dihantar->header('Authorization')[0] ?? null
        );

        // Kunci platform TIDAK disimpan dalam DB.
        $mentah = DB::table('gen_ai_providers')->where('id', $this->provider()->id)->value('api_key');
        $this->assertNull($mentah);
    }

    // -------------------------------------------------------------------
    // Had bulanan
    // -------------------------------------------------------------------

    public function test_had_bulanan_menghalang_panggilan_provider(): void
    {
        config(['open_gen_ai.image.monthly_cap' => 1]);

        // Satu job imej sudah wujud bulan ini → had tercapai.
        $sediaAda = GenAiJob::create([
            'uuid' => 'job-imej-sedia-ada',
            'provider_id' => $this->provider()->id,
            'model' => config('open_gen_ai.image_model'),
            'capability' => GenAiJob::KEMAHRIRAN_IMAGE,
            'task_type' => 'content_image',
            'status' => GenAiJob::STATUS_SUCCEEDED,
            'prompt' => 'Imej sedia ada',
        ]);
        DB::table('gen_ai_jobs')->where('id', $sediaAda->id)->update(['created_at' => now()]);

        $sebelum = GenAiJob::withoutGlobalScope('tenant')->count();

        $this->fakeReplicate();
        $piece = $this->piece();

        $hasil = app(ContentStudioService::class)->janaImej($this->tenantId, $piece->id);

        $this->assertFalse($hasil['success']);
        $this->assertSame('Monthly image limit reached (1 images).', $hasil['error']);

        Http::assertNothingSent();

        $this->assertSame(
            $sebelum,
            GenAiJob::withoutGlobalScope('tenant')->count(),
            'Tiada job baharu boleh dicipta apabila had tercapai.'
        );

        $this->assertEmpty($piece->fresh()->media_assets);
    }

    public function test_had_bulanan_tidak_mengira_job_bulan_lalu(): void
    {
        config(['open_gen_ai.image.monthly_cap' => 1]);

        $bulanLalu = GenAiJob::create([
            'uuid' => 'job-imej-bulan-lalu',
            'provider_id' => $this->provider()->id,
            'model' => config('open_gen_ai.image_model'),
            'capability' => GenAiJob::KEMAHRIRAN_IMAGE,
            'status' => GenAiJob::STATUS_SUCCEEDED,
            'prompt' => 'Imej bulan lalu',
        ]);
        DB::table('gen_ai_jobs')->where('id', $bulanLalu->id)
            ->update(['created_at' => now()->subMonthNoOverflow()->startOfMonth()]);

        $this->fakeReplicate();
        $piece = $this->piece();

        $hasil = app(ContentStudioService::class)->janaImej($this->tenantId, $piece->id);

        $this->assertTrue($hasil['success'], (string) ($hasil['error'] ?? ''));
    }

    // -------------------------------------------------------------------
    // Laluan API — auth & pengasingan tenant
    // -------------------------------------------------------------------

    public function test_tetamu_ditolak(): void
    {
        $piece = $this->piece();

        $this->postJson("/api/v1/content/pieces/{$piece->id}/image", ['format' => 'ig_post'])
            ->assertUnauthorized();
    }

    public function test_ahli_tenant_boleh_jana_imej_melalui_api(): void
    {
        $this->fakeReplicate();
        $this->profil();
        $piece = $this->piece();

        $this->sebagai(
            User::find($this->userId),
            Tenant::find($this->tenantId)
        )->postJson("/api/v1/content/pieces/{$piece->id}/image", ['format' => 'fb_link'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.url', 'https://replicate.delivery/ujian/imej.png')
            ->assertJsonPath('data.cost_rm', 0.05)
            ->assertJsonStructure(['data' => ['url', 'job_id', 'cost_rm', 'cap_left', 'media_assets']]);
    }

    public function test_kandungan_tenant_lain_ditolak(): void
    {
        $this->fakeReplicate();

        $piece = $this->piece();

        [$lainUser, $lainTenant] = $this->daftar('lain-imej@ujian.test', 'Syarikat Lain Sdn Bhd');

        $this->sebagai($lainUser, $lainTenant)
            ->postJson("/api/v1/content/pieces/{$piece->id}/image", ['format' => 'ig_post'])
            ->assertNotFound();

        Http::assertNothingSent();

        $this->assertEmpty($piece->fresh()->media_assets);
    }

    // -------------------------------------------------------------------
    // Migrasi — provider platform di-seed merentas tenant
    // -------------------------------------------------------------------

    public function test_migrasi_seed_provider_platform_merentas_tenant(): void
    {
        // Tenant kedua supaya pengasingan seed jelas.
        $this->daftar('kedua-imej@ujian.test', 'Kedua Sdn Bhd');

        DB::table('gen_ai_providers')->where('slug', 'replicate-platform')->delete();

        config(['open_gen_ai.replicate_api_key' => 'r8_test_platform_key']);

        $migrasi = require app_path(
            'Modules/OpenGenAI/database/migrations/2026_11_08_000200_seed_platform_image_provider.php'
        );
        $migrasi->up();

        $jumlahTenant = DB::table('tenants')->count();
        $jumlahProvider = DB::table('gen_ai_providers')
            ->where('slug', 'replicate-platform')
            ->count();

        $this->assertSame($jumlahTenant, $jumlahProvider);

        $provider = DB::table('gen_ai_providers')
            ->where('slug', 'replicate-platform')
            ->where('tenant_id', $this->tenantId)
            ->first();

        $this->assertNotNull($provider);
        $this->assertSame('replicate', $provider->kind);
        $this->assertSame('black-forest-labs/flux-schnell', $provider->default_model);
        $this->assertNull($provider->api_key);
        $this->assertSame(['image'], json_decode($provider->capabilities, true));
    }

    public function test_migrasi_tidak_seed_tanpa_kunci_platform(): void
    {
        DB::table('gen_ai_providers')->where('slug', 'replicate-platform')->delete();

        config(['open_gen_ai.replicate_api_key' => '']);

        $migrasi = require app_path(
            'Modules/OpenGenAI/database/migrations/2026_11_08_000200_seed_platform_image_provider.php'
        );
        $migrasi->up();

        $this->assertSame(
            0,
            DB::table('gen_ai_providers')->where('slug', 'replicate-platform')->count()
        );
    }

    // -------------------------------------------------------------------
    // Konfigurasi kos
    // -------------------------------------------------------------------

    public function test_kos_imej_guna_kadar_rata_bukan_token(): void
    {
        $this->fakeReplicate();
        $this->profil();

        $piece = $this->piece();
        $hasil = app(ContentStudioService::class)->janaImej($this->tenantId, $piece->id);

        $job = GenAiJob::withoutGlobalScope('tenant')->find($hasil['job_id']);

        $this->assertSame(0, $job->prompt_tokens);
        $this->assertSame(0, $job->completion_tokens);
        $this->assertSame(0.05, $job->cost_rm);
    }

    public function test_genai_service_tetap_rekod_kos_imej(): void
    {
        $this->fakeReplicate();

        $hasil = app(GenAiService::class)->imej('Imej ujian terus', [
            'task_type' => 'content_image',
            'model' => config('open_gen_ai.image_model'),
        ]);

        $this->assertTrue($hasil['success'], (string) ($hasil['error'] ?? ''));
        $this->assertSame(0.05, $hasil['job']->cost_rm);
    }
}
