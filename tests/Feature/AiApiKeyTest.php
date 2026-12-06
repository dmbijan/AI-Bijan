<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\Tenant;
use App\Modules\AIGateway\Models\AiModel;
use App\Modules\AIGateway\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-248: API AI serasi OpenAI dengan kunci API pelanggan.
 */
class AiApiKeyTest extends TestCase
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

    private function kunci(Tenant $tenant, array $scopes = ['ai.read', 'ai.write']): string
    {
        $jelas = 'aib_'.bin2hex(random_bytes(12));
        $this->dalamTenant($tenant);
        ApiKey::create([
            'name' => 'ujian',
            'prefix' => substr($jelas, 0, 10),
            'hash' => hash('sha256', $jelas),
            'scopes' => $scopes,
        ]);

        return $jelas;
    }

    public function test_tanpa_kunci_ditolak(): void
    {
        $this->getJson('/api/v1/ai/v1/models')->assertStatus(401)
            ->assertJsonPath('error.code', 'invalid_api_key');
    }

    public function test_kunci_salah_ditolak(): void
    {
        $this->withHeader('Authorization', 'Bearer aib_tidakwujud')
            ->getJson('/api/v1/ai/v1/models')->assertStatus(401);
    }

    public function test_kunci_sah_senarai_model_dan_baki(): void
    {
        [, $tenant] = $this->daftar('kunci@ujian.test', 'Syarikat Kunci');
        AiModel::firstOrCreate(
            ['provider_slug' => 'serveras', 'provider_model_id' => 'asai/api-ujian'],
            ['display_name' => 'API Ujian', 'tier' => 'standard', 'capabilities' => ['text'], 'max_context' => 8000, 'is_active' => true, 'availability_status' => 'available', 'provider_cost_input' => 0.000001, 'provider_cost_output' => 0.000002]
        );
        $this->dalamTenant($tenant);
        app(WalletService::class)->topUp($tenant->id, 500);
        $kunci = $this->kunci($tenant);

        $this->withHeader('Authorization', "Bearer {$kunci}")
            ->getJson('/api/v1/ai/v1/models')
            ->assertOk()
            ->assertJsonPath('object', 'list')
            ->assertJsonPath('data.0.id', 'asai/api-ujian');

        $this->withHeader('Authorization', "Bearer {$kunci}")
            ->getJson('/api/v1/ai/v1/balance')
            ->assertOk()
            ->assertJsonPath('credits', 500)
            ->assertJsonPath('rm', '5.00');
    }

    public function test_skop_baca_sahaja_tidak_boleh_chat(): void
    {
        [, $tenant] = $this->daftar('baca@ujian.test', 'Syarikat Baca');
        $kunci = $this->kunci($tenant, ['ai.read']);

        $this->withHeader('Authorization', "Bearer {$kunci}")
            ->postJson('/api/v1/ai/v1/chat/completions', [
                'model' => 'asai/api-ujian',
                'messages' => [['role' => 'user', 'content' => 'hai']],
            ])->assertStatus(403);
    }

    public function test_chat_serasi_openai_dicaj_dan_dilog(): void
    {
        [, $tenant] = $this->daftar('chatapi@ujian.test', 'Syarikat ChatAPI');
        AiModel::firstOrCreate(
            ['provider_slug' => 'serveras', 'provider_model_id' => 'asai/api-chat'],
            ['display_name' => 'API Chat', 'tier' => 'standard', 'capabilities' => ['text'], 'max_context' => 8000, 'is_active' => true, 'availability_status' => 'available', 'provider_cost_input' => 0.000001, 'provider_cost_output' => 0.000002]
        );
        $this->dalamTenant($tenant);
        app(WalletService::class)->topUp($tenant->id, 500);
        config(['ai_gateway.features.live_calls_enabled' => true]);
        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => 'Helo dari API']]],
            'usage' => ['prompt_tokens' => 1000, 'completion_tokens' => 500],
        ], 200)]);

        $kunci = $this->kunci($tenant);

        $res = $this->withHeader('Authorization', "Bearer {$kunci}")
            ->postJson('/api/v1/ai/v1/chat/completions', [
                'model' => 'asai/api-chat',
                'messages' => [['role' => 'user', 'content' => 'hai']],
            ])->assertOk()
            ->assertJsonPath('object', 'chat.completion')
            ->assertJsonPath('choices.0.message.content', 'Helo dari API')
            ->assertJsonPath('usage.prompt_tokens', 1000)
            ->assertJsonPath('billing.credits_charged', 3);

        $this->assertSame(1, DB::table('ai_usage_events')->where('tenant_id', $tenant->id)->where('status', 'success')->count());
    }
}
