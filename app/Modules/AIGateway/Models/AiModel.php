<?php

namespace App\Modules\AIGateway\Models;

use Illuminate\Database\Eloquent\Model;

class AiModel extends Model
{
    protected $table = 'ai_model_catalog';

    protected $fillable = [
        'provider_slug',
        'provider_model_id',
        'display_name',
        'tier',
        'capabilities',
        'max_context',
        'input_rate',
        'output_rate',
        'provider_cost_input',
        'provider_cost_output',
        'provider_cost_cached',
        'retail_multiplier',
        'is_active',
        'version_snapshot',
        'availability_status',
        'last_verified',
        'metadata',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'metadata' => 'array',
        'is_active' => 'boolean',
        'max_context' => 'integer',
        'input_rate' => 'decimal:6',
        'output_rate' => 'decimal:6',
        'provider_cost_input' => 'decimal:8',
        'provider_cost_output' => 'decimal:8',
        'provider_cost_cached' => 'decimal:8',
        'retail_multiplier' => 'decimal:2',
        'last_verified' => 'date',
    ];

    const TIER_FLASH = 'flash';
    const TIER_STANDARD = 'standard';
    const TIER_PREMIUM = 'premium';
    const TIER_ULTRA = 'ultra';

    const STATUS_AVAILABLE = 'available';
    const STATUS_BETA = 'beta';
    const STATUS_DEPRECATED = 'deprecated';
    const STATUS_SUNSET = 'sunset';

    // ===== Scopes =====

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->whereIn('availability_status', [self::STATUS_AVAILABLE, self::STATUS_BETA]);
    }

    public function scopeByTier($query, string $tier)
    {
        return $query->where('tier', $tier);
    }

    public function scopeByProvider($query, string $provider)
    {
        return $query->where('provider_slug', $provider);
    }

    // ===== Helpers =====

    /**
     * Dapatkan model mengikut provider_model_id
     */
    public static function findByModelId(?string $modelId): ?self
    {
        if (!$modelId) {
            return null;
        }

        return static::where('provider_model_id', $modelId)->first();
    }

    /**
     * Multiplier mengikut tier
     */
    public function tierMultiplier(): float
    {
        return (float) config("ai_gateway.tiers.{$this->tier}.multiplier", 1.0);
    }

    /**
     * Kira kredit untuk penggunaan token
     */
    public function calculateCredits(int $inputTokens, int $outputTokens): int
    {
        $baseRate = (float) config('ai_gateway.base_credit_rate', 0.0001);
        $multiplier = $this->tierMultiplier();

        $inputRate = $this->input_rate ? (float) $this->input_rate : $baseRate * $multiplier;
        $outputRate = $this->output_rate ? (float) $this->output_rate : $baseRate * $multiplier;

        $raw = ($inputTokens * $inputRate) + ($outputTokens * $outputRate);

        // Guna pembundaran minimum 100 kredit, tetapi tier lebih tinggi mesti tetap dicaj lebih.
        $roundTo = (int) config('ai_gateway.credit_rules.round_to', 100);
        $minimum = (int) config('ai_gateway.credit_rules.minimum', 100);
        $credits = (int) (ceil($raw / $roundTo) * $roundTo);

        return max($credits, (int) round($minimum * $multiplier));
    }

    /**
     * T-248: kos pembekal (RM/token) jika ada — input/output/cached.
     *
     * @return array{input: ?float, output: ?float, cached: ?float}
     */
    public function providerCosts(): array
    {
        $ada = $this->provider_cost_input !== null || $this->provider_cost_output !== null;

        return [
            'input' => $ada ? (float) $this->provider_cost_input : null,
            'output' => $ada ? (float) $this->provider_cost_output : null,
            'cached' => $this->provider_cost_cached !== null ? (float) $this->provider_cost_cached : null,
        ];
    }

    /**
     * T-248: kadar runcit per token = kos pembekal × pengganda (lalai 12).
     * Override per model menang; jika tiada kos pembekal, fallback ke kadar lama.
     *
     * @return array{input: float, output: float, multiplier: float, source: string}
     */
    public function retailRates(?float $multiplier = null): array
    {
        $setting = AiPricingSetting::semasa();
        $m = $multiplier ?? (float) ($this->retail_multiplier ?: $setting->pengganda());
        if ($m <= 0) {
            $m = $setting->pengganda();
        }

        $kos = $this->providerCosts();
        if ($kos['input'] !== null || $kos['output'] !== null) {
            return [
                'input' => round(($kos['input'] ?? 0.0) * $m, 8),
                'output' => round(($kos['output'] ?? 0.0) * $m, 8),
                'multiplier' => $m,
                'source' => 'cost_x_multiplier',
            ];
        }

        return [
            'input' => $this->input_rate !== null ? (float) $this->input_rate : (float) config('ai_gateway.base_credit_rate', 0.0001) * $this->tierMultiplier(),
            'output' => $this->output_rate !== null ? (float) $this->output_rate : (float) config('ai_gateway.base_credit_rate', 0.0001) * $this->tierMultiplier(),
            'multiplier' => $m,
            'source' => 'legacy_rate',
        ];
    }

    /**
     * Paparan untuk pelanggan — TANPA provider_model_id dalaman
     */
    public function toCustomerArray(): array
    {
        return [
            'id' => $this->id,
            'display_name' => $this->display_name,
            'tier' => $this->tier,
            'tier_label' => config("ai_gateway.tiers.{$this->tier}.label", $this->tier),
            'capabilities' => $this->capabilities,
            'max_context' => $this->max_context,
            'availability_status' => $this->availability_status,
            'best_for' => config("ai_gateway.tiers.{$this->tier}.best_for"),
        ];
    }
}
