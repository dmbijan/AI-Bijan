<?php

namespace App\Modules\AIGateway\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

class AiCreditWallet extends Model
{
    use BelongsToTenant;

    protected $table = 'ai_credit_wallets';

    protected $fillable = [
        'tenant_id',
        'balance',
        'period_quota',
        'used_this_period',
        'period_start',
        'period_end',
        'auto_recharge_enabled',
        'auto_recharge_package',
        'currency',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'period_quota' => 'decimal:2',
        'used_this_period' => 'decimal:2',
        'auto_recharge_enabled' => 'boolean',
        'period_start' => 'datetime',
        'period_end' => 'datetime',
    ];

    // ===== Helpers =====

    /**
     * Dapatkan atau cipta wallet untuk tenant
     */
    public static function forTenant(int $tenantId): self
    {
        $cari = fn () => static::firstOrCreate(
            ['tenant_id' => $tenantId],
            [
                'balance' => 0,
                'period_quota' => 0,
                'used_this_period' => 0,
                'period_start' => now()->startOfMonth(),
                'period_end' => now()->endOfMonth(),
                'currency' => 'MYR',
            ]
        );

        // T-248: servis seperti webhook CHIP mengkreditkan tenant yang dipilih
        // (bukan tenant sesi). Guna konteks tenant itu seketika — global scope
        // dan `creating` BelongsToTenant mesti konsisten, jika tidak dua tekaan.
        $ctx = app(TenantContext::class);

        if ($ctx->has() && $ctx->id() === $tenantId) {
            return $cari();
        }

        return $ctx->runAs(Tenant::query()->findOrFail($tenantId), $cari);
    }

    /**
     * Baki efektif (topup + kuota belum habis)
     */
    public function effectiveBalance(): float
    {
        $quotaRemaining = max(0, (float) $this->period_quota - (float) $this->used_this_period);

        return (float) $this->balance + $quotaRemaining;
    }

    /**
     * Peratus penggunaan kuota
     */
    public function usagePercent(): float
    {
        $quota = (float) $this->period_quota;
        if ($quota <= 0) {
            return 0.0;
        }

        return round(((float) $this->used_this_period / $quota) * 100, 2);
    }

    /**
     * Boleh guna kredit sebanyak ini?
     */
    public function canAfford(float $amount): bool
    {
        return $this->effectiveBalance() >= $amount;
    }

    /**
     * Tolak kredit — guna kuota dahulu, kemudian topup balance.
     *
     * Pulang pecahan supaya pemanggil boleh menulis ledger yang jujur:
     * penggunaan kuota TIDAK mengubah `balance`, tetapi ia tetap
     * mengurangkan baki efektif. Tanpa pecahan ini, baris ledger nampak
     * "tidak menolak apa-apa" walaupun pelanggan sudah dibelanjakan.
     *
     * @return array{from_quota: float, from_balance: float}
     */
    public function deduct(float $amount): array
    {
        if (! $this->canAfford($amount)) {
            throw new \RuntimeException('Baki kredit tidak mencukupi.');
        }

        $quotaRemaining = max(0, (float) $this->period_quota - (float) $this->used_this_period);
        $fromQuota = min($amount, $quotaRemaining);

        $this->used_this_period = (float) $this->used_this_period + $fromQuota;

        $fromBalance = $amount - $fromQuota;
        if ($fromBalance > 0) {
            $this->balance = (float) $this->balance - $fromBalance;
        }

        $this->save();

        return ['from_quota' => round($fromQuota, 2), 'from_balance' => round($fromBalance, 2)];
    }

    /**
     * Tambah kredit (top-up)
     */
    public function topUp(float $amount): void
    {
        $this->balance = (float) $this->balance + $amount;
        $this->save();
    }

    /**
     * Naikkan kuota bulanan tanpa membuang penggunaan sedia ada.
     *
     * Dipakai bila pelanggan menukar plan di tengah bulan: had baharu
     * terpakai serta-merta, tetapi kredit yang sudah digunakan bulan ini
     * tidak dihapuskan — kalau tidak, tukar plan naik = penggunaan percuma.
     */
    public function tambahKuota(float $kuotaBaru): void
    {
        $this->period_quota = max(0, $kuotaBaru);
        $this->save();
    }

    /**
     * Saldo efektif untuk ditulis dalam ledger selepas satu tolakan.
     */
    public function ledgerBalance(): float
    {
        return round($this->effectiveBalance(), 2);
    }

    /**
     * Reset kuota bulanan
     */
    public function resetPeriod(float $newQuota): void
    {
        $this->period_quota = $newQuota;
        $this->used_this_period = 0;
        $this->period_start = now()->startOfMonth();
        $this->period_end = now()->endOfMonth();
        $this->save();
    }

    /**
     * Alert yang perlu dipaparkan
     */
    public function applicableAlerts(): array
    {
        $percent = $this->usagePercent();
        $thresholds = config('ai_gateway.wallet.low_balance_alerts', [80, 50, 20]);
        $alerts = [];

        foreach ($thresholds as $threshold) {
            // Alert apabila penggunaan melebihi (100 - threshold)%
            if ($percent >= (100 - $threshold)) {
                $alerts[] = [
                    'level' => $threshold,
                    'message' => "Penggunaan kredit AI telah mencapai {$percent}% daripada kuota.",
                ];
            }
        }

        return $alerts;
    }
}
