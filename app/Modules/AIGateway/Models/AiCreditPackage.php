<?php

namespace App\Modules\AIGateway\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * T-248: pakej kredit AI yang boleh dibeli pelanggan.
 * 1 kredit = RM0.01. `credits` ialah kredit asas, `bonus_credits` kredit promosi.
 */
class AiCreditPackage extends Model
{
    protected $table = 'ai_credit_packages';

    protected $fillable = [
        'code', 'name', 'price', 'credits', 'bonus_credits',
        'validity_days', 'is_promo', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'credits' => 'integer',
        'bonus_credits' => 'integer',
        'validity_days' => 'integer',
        'is_promo' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function jumlahKredit(): int
    {
        return (int) $this->credits + (int) $this->bonus_credits;
    }

    public function toPublicArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'price' => number_format((float) $this->price, 2, '.', ''),
            'credits' => $this->jumlahKredit(),
            'bonus_credits' => (int) $this->bonus_credits,
            'rm_value' => number_format($this->jumlahKredit() / 100, 2, '.', ''),
            'is_promo' => (bool) $this->is_promo,
        ];
    }
}
