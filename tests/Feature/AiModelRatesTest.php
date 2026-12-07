<?php

namespace Tests\Feature;

use App\Modules\AIGateway\Models\AiModel;
use Database\Seeders\AiModelCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T-248: katalog model mesti padan dengan id sebenar asAI dan membawa kos pembekal.
 *
 * Sumber kadar: https://serverasai.com/v1/models (07/12/2026).
 * Sumber harga: pakej RM100 = 2,250,000,000 kredit asAI.
 */
class AiModelRatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_mengisi_sebelas_model_dengan_kos_pembekal(): void
    {
        $this->seed(AiModelCatalogSeeder::class);

        $models = AiModel::query()->get();

        $this->assertCount(11, $models);
        $this->assertSame(11, $models->filter(fn (AiModel $m) => $m->provider_cost_input !== null)->count());
        $this->assertSame(11, $models->filter(fn (AiModel $m) => $m->provider_cost_output !== null)->count());
    }

    public function test_id_model_padan_dengan_senarai_asai(): void
    {
        $asai = [
            'asai/gpt-6-astra',
            'asai/claude-opus-4.8',
            'asai/claude-opus-5',
            'asai/claude-opus-5.5',
            'asai/kimi-k3',
            'asai/qwen3.8-max',
            'asai/deepseek-v4-pro',
            'asai/glm-5.3-flash',
            'asai/minimax-m3',
            'asai/grok-4.7',
            'asai/muse-wonder-1.0',
        ];

        $ids = array_column(AiModelCatalogSeeder::modelRates(), 'id');
        sort($ids);
        sort($asai);

        $this->assertSame($asai, $ids);
    }

    public function test_setiap_id_dalam_model_routing_wujud_dalam_katalog(): void
    {
        $this->seed(AiModelCatalogSeeder::class);

        $katalog = AiModel::query()->pluck('provider_model_id')->all();

        $routing = array_merge(
            array_values(config('ai_gateway.model_routing')),
            [(string) config('ai_gateway.guardrails.fallback_model')]
        );

        foreach ($routing as $id) {
            $this->assertContains($id, $katalog, "id routing '{$id}' tiada dalam katalog");
        }
    }

    public function test_harga_runcit_ialah_kos_kali_dua_belas(): void
    {
        $this->seed(AiModelCatalogSeeder::class);

        foreach (AiModel::query()->get() as $m) {
            $r = $m->retailRates();

            $this->assertSame('cost_x_multiplier', $r['source'], $m->provider_model_id);
            $this->assertSame(12.0, $r['multiplier'], $m->provider_model_id);
            $this->assertSame(round((float) $m->provider_cost_input * 12, 8), $r['input'], $m->provider_model_id);
            $this->assertSame(round((float) $m->provider_cost_output * 12, 8), $r['output'], $m->provider_model_id);
            $this->assertGreaterThan((float) $m->provider_cost_output, $r['output'], 'output mesti lebih mahal daripada kos');
        }
    }

    public function test_kos_dibulat_ke_atas_tidak_pernah_terkurang(): void
    {
        $this->assertEqualsWithDelta(0.00000134, AiModelCatalogSeeder::providerCost(30.0), 1e-12);
        $this->assertEqualsWithDelta(0.00000067, AiModelCatalogSeeder::providerCost(15.0), 1e-12);
        $this->assertEqualsWithDelta(0.00000010, AiModelCatalogSeeder::providerCost(2.1), 1e-12);
        $this->assertGreaterThanOrEqual(2.1 * AiModelCatalogSeeder::RM_PER_ASAI_CREDIT, AiModelCatalogSeeder::providerCost(2.1));
    }

    public function test_kos_model_termahal_gpt_astra(): void
    {
        $this->seed(AiModelCatalogSeeder::class);

        $m = AiModel::query()->where('provider_model_id', 'asai/gpt-6-astra')->firstOrFail();

        $this->assertEqualsWithDelta(0.00000134, (float) $m->provider_cost_input, 1e-12);
        $this->assertEqualsWithDelta(0.00000667, (float) $m->provider_cost_output, 1e-12);
        $this->assertEqualsWithDelta(0.00000034, (float) $m->provider_cost_cached, 1e-12);
    }
}
