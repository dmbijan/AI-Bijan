<?php

namespace App\Modules\AIGateway\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * T-248: tetapan harga AI satu baris untuk platform.
 *
 * `default_multiplier` ialah pengganda runcit berbanding kos pembekal (lalai 12).
 * Hanya Super Admin boleh mengubah; nilai ini dibaca oleh AiModel::retailRates().
 */
class AiPricingSetting extends Model
{
    protected $table = 'ai_pricing_settings';

    protected $fillable = ['default_multiplier', 'minimum_charge', 'round_up_to_sen', 'updated_by'];

    protected $guarded = ['id'];

    protected $casts = [
        'default_multiplier' => 'float',
        'minimum_charge' => 'float',
        'round_up_to_sen' => 'bool',
    ];

    public static function semasa(): self
    {
        return static::query()->orderBy('id')->firstOrCreate([], [
            'default_multiplier' => 12,
            'minimum_charge' => 0.01,
            'round_up_to_sen' => true,
        ]);
    }

    public function pengganda(): float
    {
        $m = (float) $this->default_multiplier;

        return $m > 0 ? $m : 12.0;
    }
}
