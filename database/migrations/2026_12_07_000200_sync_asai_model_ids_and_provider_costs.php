<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * T-248: selaraskan katalog dengan pembekal asAI sebenar.
 *
 * Dua pembetulan, kedua-duanya disahkan 07/12/2026:
 * 1. Enam `provider_model_id` tidak wujud di https://serverasai.com/v1/models (titik vs sengkang).
 * 2. Isi `provider_cost_*` (RM per token) supaya harga runcit × 12 berkuat kuasa.
 *
 * Kadar model: kredit asAI per token (input, cache, output).
 * Harga kredit: pakej RM100 = 2,250,000,000 kredit → RM4.444444e-8 per kredit.
 * Kos RM/token = kadar × RM4.444444e-8, dibulatkan KE ATAS ke 8 tempat perpuluhan.
 * Angka di bawah ialah hasil kiraan itu, ditulis tetap supaya migrasi kekal sejarah.
 */
return new class extends Migration
{
    private const RM_PER_ASAI_CREDIT = 0.00000004444444;

    /** @var array<string, string> id lama => id sebenar pembekal */
    private const RENAMES = [
        'asai/claude-opus-4-8' => 'asai/claude-opus-4.8',
        'asai/claude-opus-5-5' => 'asai/claude-opus-5.5',
        'asai/qwen-3-8-max' => 'asai/qwen3.8-max',
        'asai/glm-5-3-flash' => 'asai/glm-5.3-flash',
        'asai/grok-4-7' => 'asai/grok-4.7',
        'asai/muse-wonder-1-0' => 'asai/muse-wonder-1.0',
    ];

    /** @var array<string, array{0: float, 1: float, 2: float}> id => kredit asAI per token (in, cache, out) */
    private const RATES = [
        'asai/gpt-6-astra' => [30.0, 7.5, 150.0],
        'asai/claude-opus-4.8' => [15.0, 3.75, 75.0],
        'asai/claude-opus-5' => [15.0, 3.75, 75.0],
        'asai/claude-opus-5.5' => [15.0, 3.75, 75.0],
        'asai/kimi-k3' => [9.0, 2.25, 45.0],
        'asai/qwen3.8-max' => [6.0, 1.5, 30.0],
        'asai/deepseek-v4-pro' => [5.0, 1.25, 25.0],
        'asai/glm-5.3-flash' => [2.8, 0.7, 14.0],
        'asai/minimax-m3' => [2.1, 0.525, 10.5],
        'asai/grok-4.7' => [6.0, 1.5, 30.0],
        'asai/muse-wonder-1.0' => [10.0, 2.5, 50.0],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ai_model_catalog')) {
            return;
        }

        $hasCost = Schema::hasColumn('ai_model_catalog', 'provider_cost_input');

        DB::transaction(function () use ($hasCost) {
            foreach (self::RENAMES as $lama => $betul) {
                DB::table('ai_model_catalog')
                    ->where('provider_slug', 'serveras')
                    ->where('provider_model_id', $lama)
                    ->update(['provider_model_id' => $betul, 'updated_at' => now()]);
            }

            if (! $hasCost) {
                return;
            }

            foreach (self::RATES as $id => [$in, $cache, $out]) {
                $kosIn = self::rmPerToken($in);
                $kosOut = self::rmPerToken($out);

                DB::table('ai_model_catalog')
                    ->where('provider_slug', 'serveras')
                    ->where('provider_model_id', $id)
                    ->update([
                        'provider_cost_input' => $kosIn,
                        'provider_cost_output' => $kosOut,
                        'provider_cost_cached' => self::rmPerToken($cache),
                        'input_rate' => round($kosIn * 12, 8),
                        'output_rate' => round($kosOut * 12, 8),
                        'last_verified' => now()->toDateString(),
                        'updated_at' => now(),
                    ]);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_model_catalog')) {
            return;
        }

        foreach (array_keys(self::RENAMES) as $lama) {
            DB::table('ai_model_catalog')
                ->where('provider_slug', 'serveras')
                ->where('provider_model_id', self::RENAMES[$lama])
                ->update(['provider_model_id' => $lama]);
        }

        if (Schema::hasColumn('ai_model_catalog', 'provider_cost_input')) {
            DB::table('ai_model_catalog')
                ->where('provider_slug', 'serveras')
                ->update([
                    'provider_cost_input' => null,
                    'provider_cost_output' => null,
                    'provider_cost_cached' => null,
                ]);
        }
    }

    private static function rmPerToken(float $asaiCreditsPerToken): float
    {
        return ceil($asaiCreditsPerToken * self::RM_PER_ASAI_CREDIT * 1e8) / 1e8;
    }
};
