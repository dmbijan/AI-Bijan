<?php

namespace Tests\Feature;

use App\Modules\AIGateway\Models\AiModel;
use App\Modules\AIGateway\Models\AiPricingSetting;
use App\Modules\AIGateway\Services\GatewayService;
use App\Modules\AIGateway\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-248: harga runcit AI = kos pembekal × pengganda (lalai 12), Super Admin sahaja.
 */
class AiPricingTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Mekanisme: setiap ujian refresh DB tetapi cache had kadar kekal.
        RateLimiter::clear('auth');
        $this->setUpAkses();
    }

    protected function tearDown(): void
    {
        // Jangan tinggalkan had kadar 'auth' untuk kelas ujian seterusnya.
        RateLimiter::clear('auth');
        parent::tearDown();
    }

    private function model(array $kos = ['input' => 0.000001, 'output' => 0.000002]): AiModel
    {
        return AiModel::firstOrCreate(
            ['provider_slug' => 'serveras', 'provider_model_id' => 'asai/harga-ujian'],
            [
                'display_name' => 'Model Harga',
                'tier' => 'standard',
                'capabilities' => ['text'],
                'max_context' => 128000,
                'is_active' => true,
                'availability_status' => 'available',
                'provider_cost_input' => $kos['input'],
                'provider_cost_output' => $kos['output'],
            ]
        );
    }

    public function test_lalai_pengganda_ialah_12(): void
    {
        $this->assertSame(12.0, AiPricingSetting::semasa()->pengganda());
    }

    public function test_kadar_runcit_ialah_kos_kali_pengganda(): void
    {
        $m = $this->model(['input' => 0.000001, 'output' => 0.000002]);

        $r = $m->retailRates();
        $this->assertSame('cost_x_multiplier', $r['source']);
        $this->assertSame(12.0, $r['multiplier']);
        $this->assertSame(0.000012, $r['input']);
        $this->assertSame(0.000024, $r['output']);
    }

    public function test_override_pengganda_per_model(): void
    {
        $m = $this->model();
        $m->update(['retail_multiplier' => 15]);

        $this->assertSame(15.0, $m->fresh()->retailRates()['multiplier']);
    }

    public function test_model_tiada_kos_guna_kadar_lama(): void
    {
        $m = AiModel::firstOrCreate(
            ['provider_slug' => 'serveras', 'provider_model_id' => 'asai/harga-lama'],
            ['display_name' => 'Lama', 'tier' => 'flash', 'capabilities' => ['text'], 'max_context' => 8000,
                'is_active' => true, 'availability_status' => 'available']
        );

        $this->assertSame('legacy_rate', $m->retailRates()['source']);
    }

    public function test_super_admin_boleh_ubah_pengganda(): void
    {
        [$owner, $tenant] = $this->daftar('pemilik@ujian.test', 'Syarikat Harga');
        $this->sebagai($owner, $tenant);
        $owner->forceFill(['is_platform_admin' => true])->save();
        $this->sebagai($owner->fresh(), $tenant);
        $res = $this->withHeaders(['X-Tenant' => $tenant->ulid])->putJson('/api/v1/ai-gateway/admin/pricing', ['default_multiplier' => 10]);
        $res->assertOk()->assertJsonPath('data.default_multiplier', 10);
        $this->assertSame(10.0, AiPricingSetting::semasa()->pengganda());
    }

    public function test_bukan_super_admin_tidak_boleh_ubah_harga(): void
    {
        [$owner, $tenant] = $this->daftar('biasa2@ujian.test', 'Syarikat Biasa');
        $this->sebagai($owner, $tenant);

        $this->putJson('/api/v1/ai-gateway/admin/pricing', ['default_multiplier' => 1])->assertForbidden();
        $this->assertSame(12.0, AiPricingSetting::semasa()->pengganda());
    }

    public function test_caj_chat_guna_kos_kali_12_dan_tulis_ledger(): void
    {
        $this->model(['input' => 0.000001, 'output' => 0.000002]);
        config(['ai_gateway.features.live_calls_enabled' => true, 'ai_gateway.model_routing.reasoning' => 'asai/harga-ujian']);
        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['content' => 'Jawapan ujian']]],
            'usage' => ['prompt_tokens' => 1000, 'completion_tokens' => 500],
        ], 200)]);
        [$user, $tenant] = $this->daftar('guna2@ujian.test', 'Syarikat Guna');
        $this->dalamTenant($tenant);
        app(WalletService::class)->topUp($tenant->id, 100);

        $res = app(GatewayService::class)->call(
            $tenant->id,
            [['role' => 'user', 'content' => 'Ujian harga']],
            'reasoning',
            ['user_id' => $user->id, 'max_output_tokens' => 200]
        );

        $this->assertTrue($res['success']);
        // RM = (1000×0.000001 + 500×0.000002) × 12 = RM0.024 → 2.4 sen, dibundarkan naik = 3 kredit.
        $this->assertSame(3, $res['usage']['credits_charged']);

        $ledger = DB::table('ai_wallet_ledger')
            ->where('tenant_id', $tenant->id)->where('type', 'deduction')->first();
        $this->assertNotNull($ledger, 'Caj penggunaan mesti ditulis ke ledger.');
        $this->assertLessThan(0, (float) $ledger->amount);
    }
}
