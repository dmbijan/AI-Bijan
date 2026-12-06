<?php

namespace App\Modules\AIGateway\Services;

use App\Modules\AIGateway\Models\AiCreditReservation;
use App\Modules\AIGateway\Models\AiCreditWallet;
use App\Modules\AIGateway\Models\AiUsageEvent;
use Illuminate\Support\Facades\DB;

/**
 * AI Credit Wallet Service (BAB 22)
 */
class WalletService
{
    /**
     * Dapatkan wallet tenant
     */
    public function get(int $tenantId): AiCreditWallet
    {
        return AiCreditWallet::forTenant($tenantId);
    }

    /**
     * Tambah kredit (top-up)
     */
    public function topUp(int $tenantId, float $amount, array $meta = []): AiCreditWallet
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Jumlah top-up mesti positif.');
        }

        return DB::transaction(function () use ($tenantId, $amount, $meta) {
            $wallet = AiCreditWallet::forTenant($tenantId);
            $wallet->topUp($amount);

            DB::table('ai_wallet_ledger')->insert([
                'tenant_id' => $tenantId,
                'type' => 'top_up',
                'amount' => $amount,
                'balance_after' => $wallet->balance,
                'reference' => $meta['reference'] ?? null,
                'description' => $meta['description'] ?? 'Top-up kredit AI',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $wallet->fresh();
        });
    }

    /**
     * Tolak kredit manual (contoh: pelarasan)
     */
    public function deduct(int $tenantId, float $amount, string $description): AiCreditWallet
    {
        return DB::transaction(function () use ($tenantId, $amount, $description) {
            $wallet = AiCreditWallet::forTenant($tenantId);
            $wallet->deduct($amount);

            DB::table('ai_wallet_ledger')->insert([
                'tenant_id' => $tenantId,
                'type' => 'deduction',
                'amount' => -$amount,
                'balance_after' => $wallet->balance,
                'reference' => null,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $wallet->fresh();
        });
    }

    // ===== T-248: reserve-then-settle =====

    /**
     * Baki yang benar-benar boleh dipakai — tolak hold aktif.
     * Dikira dari ledger supaya tetap betul walaupun dua proses serentak.
     */
    public function available(int $tenantId): float
    {
        $wallet = AiCreditWallet::forTenant($tenantId);
        $held = (float) AiCreditReservation::query()
            ->where('tenant_id', $tenantId)
            ->aktif()
            ->sum('amount');

        return round($wallet->effectiveBalance() - $held, 2);
    }

    /**
     * Tahan anggaran kredit sebelum panggilan AI.
     * Pulang rekod hold, atau null jika baki tidak cukup.
     */
    public function reserve(int $tenantId, float $amount, string $description = '', ?string $reference = null): ?AiCreditReservation
    {
        if ($amount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($tenantId, $amount, $description, $reference) {
            $tersedia = $this->available($tenantId);
            if ($tersedia + 0.0001 < $amount) {
                return null;
            }

            return AiCreditReservation::create([
                'tenant_id' => $tenantId,
                'reference' => $reference ?? (string) \Illuminate\Support\Str::ulid(),
                'amount' => $amount,
                'status' => AiCreditReservation::STATUS_HELD,
                'description' => mb_substr($description, 0, 255),
            ]);
        });
    }

    /**
     * Selesaikan hold dengan jumlah sebenar — tolak dari wallet dan tulis ledger.
     * Jika sebenar lebih besar daripada hold, cuba ambil baki tambahan; jika tidak
     * cukup, caj sebanyak yang ada (jangan biarkan penggunaan percuma).
     */
    public function settle(AiCreditReservation $hold, float $actual, string $description = ''): AiCreditWallet
    {
        return DB::transaction(function () use ($hold, $actual, $description) {
            $id = $hold->id;
            $hold = AiCreditReservation::query()->lockForUpdate()->find($id);
            if ($hold === null) {
                throw new \RuntimeException('Hold kredit tidak wujud.');
            }
            if ($hold->status !== AiCreditReservation::STATUS_HELD) {
                return AiCreditWallet::forTenant($hold->tenant_id);
            }

            $wallet = AiCreditWallet::forTenant($hold->tenant_id);
            $caj = round(min($actual, max((float) $wallet->effectiveBalance(), 0)), 2);

            if ($caj > 0) {
                $wallet->deduct($caj);
                DB::table('ai_wallet_ledger')->insert([
                    'tenant_id' => $hold->tenant_id,
                    'type' => 'deduction',
                    'amount' => -$caj,
                    'balance_after' => $wallet->balance,
                    'reference' => $hold->reference,
                    'description' => $description ?: ($hold->description ?: 'Penggunaan AI'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $hold->update([
                'status' => AiCreditReservation::STATUS_SETTLED,
                'settled_amount' => $caj,
            ]);

            return $wallet->fresh();
        });
    }

    /**
     * Lepaskan hold tanpa mengecaj — panggilan gagal atau dibatalkan.
     */
    public function release(AiCreditReservation $hold, string $reason = ''): void
    {
        DB::transaction(function () use ($hold, $reason) {
            $hold = AiCreditReservation::query()->lockForUpdate()->find($hold->id);
            if ($hold === null || $hold->status !== AiCreditReservation::STATUS_HELD) {
                return;
            }

            $hold->update([
                'status' => AiCreditReservation::STATUS_RELEASED,
                'description' => mb_substr(trim(($hold->description ?? '').' — dilepas: '.$reason), 0, 255),
            ]);
        });
    }

    /**
     * T-248: tarik balik kredit selepas refund — debit baki yang tinggal.
     * Baki tidak boleh jadi negatif; selebihnya dicatat dalam description.
     */
    public function tarikBalik(int $tenantId, float $amount, string $description = ''): AiCreditWallet
    {
        return DB::transaction(function () use ($tenantId, $amount, $description) {
            $wallet = AiCreditWallet::forTenant($tenantId);
            $baki = (float) $wallet->balance;
            $tarik = round(min($amount, max($baki, 0)), 2);

            if ($tarik > 0) {
                $wallet->balance = $baki - $tarik;
                $wallet->save();
            }

            DB::table('ai_wallet_ledger')->insert([
                'tenant_id' => $tenantId,
                'type' => 'refund',
                'amount' => -$tarik,
                'balance_after' => $wallet->balance,
                'reference' => null,
                'description' => $description ?: 'Refund kredit AI',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $wallet->fresh();
        });
    }

    /**
     * Reset kuota bulanan
     */
    public function resetMonthlyQuota(int $tenantId, float $quota): AiCreditWallet
    {
        $wallet = AiCreditWallet::forTenant($tenantId);
        $wallet->resetPeriod($quota);

        return $wallet->fresh();
    }

    /**
     * Sejarah ledger
     */
    public function ledger(int $tenantId, int $limit = 50): array
    {
        if (!DB::getSchemaBuilder()->hasTable('ai_wallet_ledger')) {
            return [];
        }

        return DB::table('ai_wallet_ledger')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Ringkasan penggunaan
     */
    public function usageSummary(int $tenantId, $from = null, $to = null): array
    {
        $from = $from ?? now()->startOfMonth();
        $to = $to ?? now();

        $base = AiUsageEvent::forTenant($tenantId)->between($from, $to);

        $wallet = AiCreditWallet::forTenant($tenantId);

        return [
            'wallet' => [
                'balance' => (float) $wallet->balance,
                'period_quota' => (float) $wallet->period_quota,
                'used_this_period' => (float) $wallet->used_this_period,
                'effective_balance' => $wallet->effectiveBalance(),
                'usage_percent' => $wallet->usagePercent(),
                'period_start' => $wallet->period_start,
                'period_end' => $wallet->period_end,
            ],
            'usage' => [
                'total_requests' => (clone $base)->count(),
                'successful' => (clone $base)->successful()->count(),
                'failed' => (clone $base)->where('status', AiUsageEvent::STATUS_FAILED)->count(),
                'blocked' => (clone $base)->where('status', AiUsageEvent::STATUS_BLOCKED)->count(),
                'total_tokens' => (int) (clone $base)->sum('total_tokens'),
                'total_credits' => (int) (clone $base)->sum('credits_charged'),
                'avg_latency_ms' => (int) round((clone $base)->avg('latency_ms') ?? 0),
            ],
            'by_model' => (clone $base)
                ->select('model_display_name', DB::raw('count(*) as requests'), DB::raw('sum(credits_charged) as credits'))
                ->groupBy('model_display_name')
                ->get()
                ->toArray(),
            'by_agent' => (clone $base)
                ->whereNotNull('agent_key')
                ->select('agent_key', DB::raw('count(*) as requests'), DB::raw('sum(credits_charged) as credits'))
                ->groupBy('agent_key')
                ->get()
                ->toArray(),
            'period' => ['from' => $from, 'to' => $to],
        ];
    }

    /**
     * Alert baki rendah
     */
    public function alerts(int $tenantId): array
    {
        return $this->get($tenantId)->applicableAlerts();
    }
}
