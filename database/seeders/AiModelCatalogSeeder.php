<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder katalog model AI — kadar sebenar asAI (serverasai.com).
 *
 * Sumber (disahkan 07/12/2026):
 * - Kadar model: https://serverasai.com/v1/models — "Rates = credits per token (input, cache, output)".
 * - Harga kredit: pakej RM100 = 2,250,000,000 kredit → RM4.4444e-8 per kredit asAI.
 *
 * `provider_cost_*` disimpan dalam RM per token, dibulatkan KE ATAS ke 8 tempat perpuluhan
 * (lajur decimal(12,8)) supaya kos tidak pernah terkurang.
 * Harga runcit = kos × 12 (AiPricingSetting::default_multiplier), dikira oleh AiModel::retailRates().
 *
 * Jalankan: php artisan db:seed --class=AiModelCatalogSeeder
 */
class AiModelCatalogSeeder extends Seeder
{
    /** RM per kredit asAI — pakej RM100, kadar terbaik. */
    public const RM_PER_ASAI_CREDIT = 0.00000004444444;

    /**
     * id = provider_model_id sebenar; rates = kredit asAI per token (input, cache, output).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function modelRates(): array
    {
        return [
            ['id' => 'asai/gpt-6-astra', 'name' => 'GPT-6 Astra', 'tier' => 'standard', 'context' => 128000,
                'rates' => [30.0, 7.5, 150.0], 'capabilities' => ['text', 'code', 'reasoning']],
            ['id' => 'asai/claude-opus-4.8', 'name' => 'Claude Opus 4.8', 'tier' => 'premium', 'context' => 200000,
                'rates' => [15.0, 3.75, 75.0], 'capabilities' => ['text', 'code', 'reasoning']],
            ['id' => 'asai/claude-opus-5', 'name' => 'Claude Opus 5', 'tier' => 'premium', 'context' => 200000,
                'rates' => [15.0, 3.75, 75.0], 'capabilities' => ['text', 'code', 'reasoning']],
            ['id' => 'asai/claude-opus-5.5', 'name' => 'Claude Opus 5.5', 'tier' => 'ultra', 'context' => 400000,
                'rates' => [15.0, 3.75, 75.0], 'capabilities' => ['text', 'code', 'reasoning']],
            ['id' => 'asai/kimi-k3', 'name' => 'Kimi K3', 'tier' => 'ultra', 'context' => 200000,
                'rates' => [9.0, 2.25, 45.0], 'capabilities' => ['text', 'long_context']],
            ['id' => 'asai/qwen3.8-max', 'name' => 'Qwen 3.8 Max', 'tier' => 'standard', 'context' => 128000,
                'rates' => [6.0, 1.5, 30.0], 'capabilities' => ['text', 'multilingual']],
            ['id' => 'asai/deepseek-v4-pro', 'name' => 'DeepSeek V4 Pro', 'tier' => 'standard', 'context' => 128000,
                'rates' => [5.0, 1.25, 25.0], 'capabilities' => ['text', 'code']],
            ['id' => 'asai/glm-5.3-flash', 'name' => 'GLM 5.3 Flash', 'tier' => 'flash', 'context' => 32000,
                'rates' => [2.8, 0.7, 14.0], 'capabilities' => ['text']],
            ['id' => 'asai/minimax-m3', 'name' => 'MiniMax M3', 'tier' => 'flash', 'context' => 64000,
                'rates' => [2.1, 0.525, 10.5], 'capabilities' => ['text']],
            ['id' => 'asai/grok-4.7', 'name' => 'Grok 4.7', 'tier' => 'standard', 'context' => 128000,
                'rates' => [6.0, 1.5, 30.0], 'capabilities' => ['text', 'realtime']],
            ['id' => 'asai/muse-wonder-1.0', 'name' => 'Muse Wonder 1.0', 'tier' => 'standard', 'context' => 64000,
                'rates' => [10.0, 2.5, 50.0], 'capabilities' => ['text', 'creative']],
        ];
    }

    /** Kos pembekal RM/token, dibulatkan ke atas ke 8 tempat perpuluhan. */
    public static function providerCost(float $asaiCreditsPerToken): float
    {
        $rm = $asaiCreditsPerToken * self::RM_PER_ASAI_CREDIT;

        return ceil($rm * 1e8) / 1e8;
    }

    public function run(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('ai_model_catalog')) {
            $this->command?->error('Jadual ai_model_catalog tidak wujud. Jalankan migrate dahulu.');

            return;
        }

        $hasCost = DB::getSchemaBuilder()->hasColumn('ai_model_catalog', 'provider_cost_input');

        $now = now();
        $count = 0;

        foreach (self::modelRates() as $model) {
            [$in, $cache, $out] = $model['rates'];

            $kos = self::providerCost($in);
            $kosOut = self::providerCost($out);

            $row = [
                'display_name' => $model['name'],
                'tier' => $model['tier'],
                'capabilities' => json_encode($model['capabilities']),
                'max_context' => $model['context'],
                'input_rate' => round($kos * 12, 8),
                'output_rate' => round($kosOut * 12, 8),
                'is_active' => true,
                'availability_status' => 'available',
                'last_verified' => now()->toDateString(),
                'updated_at' => $now,
            ];

            if ($hasCost) {
                $row['provider_cost_input'] = $kos;
                $row['provider_cost_output'] = $kosOut;
                $row['provider_cost_cached'] = self::providerCost($cache);
            }

            $exists = DB::table('ai_model_catalog')
                ->where('provider_slug', 'serveras')
                ->where('provider_model_id', $model['id'])
                ->exists();

            if (! $exists) {
                $row['created_at'] = $now;
            }

            DB::table('ai_model_catalog')->updateOrInsert(
                ['provider_slug' => 'serveras', 'provider_model_id' => $model['id']],
                $row
            );
            $count++;
        }

        $this->command?->info("{$count} model AI dimasukkan/dikemas kini dengan kos pembekal asAI.");
        $this->command?->info('Harga runcit = kos × 12 (AiPricingSetting::default_multiplier).');
    }
}
