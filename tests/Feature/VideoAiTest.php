<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Modules\OpenGenAI\Models\GenAiJob;
use App\Modules\OpenGenAI\Services\VideoGenService;
use App\Modules\VideoStudio\Models\VideoProject;
use App\Modules\VideoStudio\Services\VideoRenderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * VideoStudio AI — penjanaan video teks-ke-video async (T-251c).
 *
 * Semua panggilan Replicate diganti `Http::fake()` — tiada perbelanjaan
 * sebenar dan tiada kunci sebenar dalam ujian.
 */
class VideoAiTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected int $tenantId;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth');
        $this->setUpAkses();

        [$user, $tenant] = $this->daftar('video-ai@ujian.test', 'Studio Video AI');
        $this->tenantId = $tenant->id;
        $this->dalamTenant($tenant);

        config([
            'open_gen_ai.video_model' => 'wan-video/wan-2.5-t2v-fast',
            'open_gen_ai.video.model' => 'wan-video/wan-2.5-t2v-fast',
            'open_gen_ai.video.monthly_cap' => 20,
            'open_gen_ai.replicate_api_key' => 'r8_test_key',
            'open_gen_ai.replicate_base_url' => 'https://api.replicate.com/v1',
        ]);
    }

    private function projekJob(array $meta = []): GenAiJob
    {
        return GenAiJob::create([
            'uuid' => (string) Str::uuid(),
            'model' => 'wan-video/wan-2.5-t2v-fast',
            'capability' => GenAiJob::KEMAHRIRAN_VIDEO,
            'status' => GenAiJob::STATUS_RUNNING,
            'prompt' => 'A rose bouquet in morning light.',
            'output_meta' => array_merge(['prediction_id' => 'pred-123', 'status' => 'starting'], $meta),
            'started_at' => now(),
        ]);
    }

    public function test_hantar_mengembalikan_running_dengan_prediction_id(): void
    {
        Http::fake([
            'https://api.replicate.com/v1/models/wan-video/wan-2.5-t2v-fast/predictions' => Http::response([
                'id' => 'pred-123',
                'status' => 'starting',
            ], 201),
        ]);

        $hasil = app(VideoGenService::class)->hantar($this->tenantId, 'A rose bouquet in morning light.');

        $this->assertTrue($hasil['success']);
        $this->assertSame('pred-123', $hasil['prediction_id']);
        $this->assertSame(GenAiJob::STATUS_RUNNING, $hasil['job']->status);
        $this->assertSame('pred-123', $hasil['job']->output_meta['prediction_id']);

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/predictions')
                && $request->hasHeader('Prefer', 'respond-async')
                && ($request['input']['prompt'] ?? null) === 'A rose bouquet in morning light.';
        });
    }

    public function test_semak_succeeded_mengisi_output_url_dan_menamatkan_job(): void
    {
        $job = $this->projekJob();

        Http::fake([
            'https://api.replicate.com/v1/predictions/pred-123' => Http::response([
                'id' => 'pred-123',
                'status' => 'succeeded',
                'output' => ['https://replicate.delivery/xyz/out.mp4'],
                'metrics' => ['predict_time' => 10.0],
            ], 200),
        ]);

        $selepas = app(VideoGenService::class)->semak($job);

        $this->assertSame(GenAiJob::STATUS_SUCCEEDED, $selepas->status);
        $this->assertSame('https://replicate.delivery/xyz/out.mp4', $selepas->output_url);
        $this->assertNotNull($selepas->completed_at);
        $this->assertGreaterThan(0, $selepas->cost_rm);
    }

    public function test_semak_failed_merekod_error_message(): void
    {
        $job = $this->projekJob();

        Http::fake([
            'https://api.replicate.com/v1/predictions/pred-123' => Http::response([
                'id' => 'pred-123',
                'status' => 'failed',
                'error' => 'NSFW content detected',
            ], 200),
        ]);

        $selepas = app(VideoGenService::class)->semak($job);

        $this->assertSame(GenAiJob::STATUS_FAILED, $selepas->status);
        $this->assertSame('NSFW content detected', $selepas->error_message);
        $this->assertNotNull($selepas->completed_at);
    }

    public function test_had_bulanan_menyekat_sebelum_http(): void
    {
        config(['open_gen_ai.video.monthly_cap' => 1]);
        $this->projekJob();

        Http::fake();

        $hasil = app(VideoGenService::class)->hantar($this->tenantId, 'Video kedua sepatutnya disekat.');

        $this->assertFalse($hasil['success']);
        $this->assertSame('Monthly AI video limit reached (1 videos).', $hasil['error']);
        $this->assertNull($hasil['job']);
        Http::assertNothingSent();
        $this->assertSame(1, GenAiJob::query()->where('capability', GenAiJob::KEMAHRIRAN_VIDEO)->count());
    }

    public function test_poll_tertunggak_mengemas_kini_job(): void
    {
        $this->projekJob();

        Http::fake([
            'https://api.replicate.com/v1/predictions/pred-123' => Http::response([
                'id' => 'pred-123',
                'status' => 'succeeded',
                'output' => 'https://replicate.delivery/xyz/out.mp4',
            ], 200),
        ]);

        $hasil = app(VideoGenService::class)->pollTertunggak($this->tenantId);

        $this->assertSame(1, $hasil['checked']);
        $this->assertSame(1, $hasil['succeeded']);
    }

    public function test_laluan_ai_memerlukan_kebenaran(): void
    {
        Http::fake([
            'https://api.replicate.com/v1/models/*' => Http::response(['id' => 'pred-9', 'status' => 'starting'], 201),
            'https://api.replicate.com/v1/predictions/*' => Http::response(['id' => 'pred-9', 'status' => 'processing'], 200),
        ]);

        $owner = User::where('email', 'video-ai@ujian.test')->first();
        $tenant = Tenant::find($this->tenantId);

        $this->sebagai($owner, $tenant)
            ->postJson('/api/v1/video-studio/ai', ['prompt' => 'Sunset over rice fields', 'format' => '9:16'])
            ->assertStatus(202)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['project_id', 'job_id']]);

        $projectId = VideoProject::withoutGlobalScopes()->where('source', VideoProject::SOURCE_AI)->value('id');
        $this->assertNotNull($projectId);

        $this->getJson('/api/v1/video-studio/ai/'.$projectId)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.project_id', $projectId);

        // Juruwang tiada kebenaran video_studio.
        $kasir = $this->jemput($owner, $tenant, 'kasir-video@ujian.test', ['cashier']);
        $h = $this->sebagai($kasir, $tenant);
        $h->postJson('/api/v1/video-studio/ai', ['prompt' => 'x'])->assertForbidden();
        $h->getJson('/api/v1/video-studio/ai/'.$projectId)->assertForbidden();
    }

    public function test_mula_ai_mencipta_projek_ai_dengan_job(): void
    {
        Http::fake([
            'https://api.replicate.com/v1/models/*' => Http::response(['id' => 'pred-77', 'status' => 'starting'], 201),
        ]);

        $hasil = app(VideoRenderService::class)
            ->mulaAi($this->tenantId, ['prompt' => 'Product teaser', 'format' => '16:9']);

        $this->assertTrue($hasil['success']);
        $projek = VideoProject::find($hasil['project_id']);
        $this->assertSame(VideoProject::SOURCE_AI, $projek->source);
        $this->assertSame('16:9', $projek->aspect_ratio);
        $this->assertSame('pred-77', $projek->settings['ai']['prediction_id']);
        $this->assertSame($hasil['job_id'], $projek->settings['ai']['job_id']);

        // Status AI: job masih berjalan → projek rendering.
        $status = app(VideoRenderService::class)->statusAi($projek);
        $this->assertSame('pred-77', $status['prediction_id']);
        $this->assertContains($status['status'], ['queued', 'rendering']);
    }
}
