<?php

namespace App\Modules\AIGateway\Services;

use App\Models\Plan;
use App\Models\Tenant;
use App\Modules\AIGateway\Models\AiCreditReservation;
use App\Modules\AIGateway\Models\AiCreditWallet;
use App\Modules\AIGateway\Models\AiUsageEvent;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * AI Credit Wallet Service (BAB 22)
 *
 * Semua method di sini menerima `$tenantId` secara eksplisit kerana ia dipanggil
 * daripada tiga tempat: permintaan HTTP (konteks sudah ditetapkan middleware),
 * webhook bayaran CHIP dan cron (konteks KOSONG). Tanpa penetapan konteks,
 * model `BelongsToTenant` menolak cipta rekod dan menapis setiap bacaan ke
 * tenant 0 — jadi dompet pelanggan tidak pernah dikreditkan.
 *
 * Dua lapisan (sengaja):
 *  1. `AiCreditWallet::forTenant()` sendiri menetapkan konteks bila perlu, jadi
 *     pemanggil terus model itu selamat.
 *  2. `dalamTenant()` di sini membungkus keseluruhan transaksi kerana method
 *     lain turut menyentuh model ber-skop tenant — `AiCreditReservation`
 *     (reserve/settle/release) dan `AiUsageEvent` (usageSummary). Tanpa
 *     bungkusan ini, `AiCreditReservation::create()` masih akan membaling dalam
 *     webhook, dan `available()` akan mengira baki yang salah.
 */
class WalletService
{
    /**
     * Jalankan kerja dengan konteks tenant yang betul.
     *
     * Jika permintaan sudah berada dalam tenant yang sama, terus jalankan;
     * jika konteks kosong (webhook/cron) atau tenant lain, tetapkan sementara.
     * Tenant BUKAN diambil daripada sebarang input pelanggan — pemanggil mesti
     * memberi `$tenantId` daripada rekod pembayaran yang sudah disahkan.
     *
     * @template T
     *
     * @param  callable():T  $kerja
     * @return T
     */
    private function dalamTenant(int $tenantId, callable $kerja): mixed
    {
        $ctx = app(TenantContext::class);
        if ($ctx->has() && (int) $ctx->id() === $tenantId) {
            return $kerja();
        }

        $tenant = Tenant::query()->find($tenantId);
        if ($tenant === null) {
            throw new \RuntimeException("Tenant {$tenantId} tidak wujud untuk transaksi dompet.");
        }

        return $ctx->runAs($tenant, $kerja);
    }

    /**
     * Dapatkan wallet tenant
     */
    public function get(int $tenantId): AiCreditWallet
    {
        return $this->dalamTenant($tenantId, fn () => AiCreditWallet::forTenant($tenantId));
    }

    /**
     * Huraian ledger yang menyebut dari mana kredit diambil.
     *
     * Baris ledger lama hanya menyebut jumlah; jika kuota plan yang dipakai,
     * lajur `balance_after` tidak berubah dan pembaca menyangka tiada caj.
     * Sekarang setiap baris menulis pecahan kuota/ top-up.
     *
     * @param  array{from_quota: float, from_balance: float}  $pecahan
     */
    private function huraianTolakan(string $asas, array $pecahan): string
    {
        $bahagian = [];

        if (($pecahan['from_quota'] ?? 0) > 0) {
            $bahagian[] = 'kuota '.number_format((float) $pecahan['from_quota'], 2);
        }

        if (($pecahan['from_balance'] ?? 0) > 0) {
            $bahagian[] = 'top-up '.number_format((float) $pecahan['from_balance'], 2);
        }

        if ($bahagian === []) {
            return mb_substr($asas, 0, 255);
        }

        return mb_substr($asas.' — '.implode(' + ', $bahagian), 0, 255);
    }

    /**
     * Selaraskan kuota bulanan wallet dengan `plans.ai_credits_monthly`.
     *
     * Inilah jambatan yang hilang: plan menjanjikan kredit bulanan, tetapi
     * tiada kod yang menulisnya ke wallet. Dipanggil semasa provisioning,
     * tukar plan, bayaran langganan disahkan, dan pada reset bulanan.
     *
     * • Naik kuota di tengah bulan: had baharu serta-merta, penggunaan kekal.
     * • Reset bulanan: penggunaan dikosongkan, kuota dikekalkan.
     */
    public function syncPlanQuota(int $tenantId, ?int $planId = null, bool $resetPeriod = false): AiCreditWallet
    {
        return $this->dalamTenant($tenantId, function () use ($tenantId, $planId, $resetPeriod) {
            $planId ??= (int) (DB::table('tenants')->where('id', $tenantId)->value('plan_id'));

            // Tenant tanpa plan (cth. data lama) tidak boleh kehilangan kuota
            // yang sudah wujud hanya kerana tiada `plan_id` untuk dibaca.
            if ($planId <= 0) {
                return AiCreditWallet::forTenant($tenantId);
            }

            $kuota = (float) (Plan::query()->whereKey($planId)->value('ai_credits_monthly') ?? 0);

            $wallet = AiCreditWallet::forTenant($tenantId);

            if ($resetPeriod) {
                $wallet->resetPeriod($kuota);

                return $wallet->fresh();
            }

            $lama = (float) $wallet->period_quota;

            if ($kuota !== $lama || $wallet->period_start === null) {
                $wallet->tambahKuota($kuota);

                if ($wallet->period_start === null) {
                    $wallet->period_start = now()->startOfMonth();
                    $wallet->period_end = now()->endOfMonth();
                }

                $wallet->save();

                DB::table('ai_wallet_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'type' => 'reset',
                    'amount' => round($kuota - $lama, 2),
                    'balance_after' => $wallet->ledgerBalance(),
                    'reference' => 'PLAN:'.$planId,
                    'description' => 'Kuota kredit plan bulanan: '.number_format($lama, 2).' → '.number_format($kuota, 2),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $wallet->fresh();
        });
    }

    /**
     * Tambah kredit (top-up)
     */
    public function topUp(int $tenantId, float $amount, array $meta = []): AiCreditWallet
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Jumlah top-up mesti positif.');
        }

        return $this->dalamTenant($tenantId, fn () => DB::transaction(function () use ($tenantId, $amount, $meta) {
            $wallet = AiCreditWallet::forTenant($tenantId);
            $wallet->topUp($amount);

            DB::table('ai_wallet_ledger')->insert([
                'tenant_id' => $tenantId,
                'type' => 'top_up',
                'amount' => $amount,
                'balance_after' => $wallet->ledgerBalance(),
                'reference' => $meta['reference'] ?? null,
                'description' => $meta['description'] ?? 'Top-up kredit AI',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $wallet->fresh();
        }));
    }

    /**
     * Tolak kredit manual (contoh: pelarasan)
     */
    public function deduct(int $tenantId, float $amount, string $description): AiCreditWallet
    {
        return $this->dalamTenant($tenantId, fn () => DB::transaction(function () use ($tenantId, $amount, $description) {
            $wallet = AiCreditWallet::forTenant($tenantId);
            $pecahan = $wallet->deduct($amount);

            DB::table('ai_wallet_ledger')->insert([
                'tenant_id' => $tenantId,
                'type' => 'deduction',
                'amount' => -$amount,
                'balance_after' => $wallet->ledgerBalance(),
                'reference' => null,
                'description' => $this->huraianTolakan($description, $pecahan),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $wallet->fresh();
        }));
    }

    // ===== T-248: reserve-then-settle =====

    /**
     * Baki yang benar-benar boleh dipakai — tolak hold aktif.
     * Dikira dari ledger supaya tetap betul walaupun dua proses serentak.
     */
    public function available(int $tenantId): float
    {
        return $this->dalamTenant($tenantId, function () use ($tenantId) {
            $wallet = AiCreditWallet::forTenant($tenantId);
            $held = (float) AiCreditReservation::query()
                ->where('tenant_id', $tenantId)
                ->aktif()
                ->sum('amount');

            return round($wallet->effectiveBalance() - $held, 2);
        });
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

        return $this->dalamTenant($tenantId, fn () => DB::transaction(function () use ($tenantId, $amount, $description, $reference) {
            $tersedia = $this->available($tenantId);
            if ($tersedia + 0.0001 < $amount) {
                return null;
            }

            return AiCreditReservation::create([
                'tenant_id' => $tenantId,
                'reference' => $reference ?? (string) Str::ulid(),
                'amount' => $amount,
                'status' => AiCreditReservation::STATUS_HELD,
                'description' => mb_substr($description, 0, 255),
            ]);
        }));
    }

    /**
     * Selesaikan hold dengan jumlah sebenar — tolak dari wallet dan tulis ledger.
     * Jika sebenar lebih besar daripada hold, cuba ambil baki tambahan; jika tidak
     * cukup, caj sebanyak yang ada (jangan biarkan penggunaan percuma).
     */
    public function settle(AiCreditReservation $hold, float $actual, string $description = ''): AiCreditWallet
    {
        return $this->dalamTenant($hold->tenant_id, fn () => DB::transaction(function () use ($hold, $actual, $description) {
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
                $pecahan = $wallet->deduct($caj);
                DB::table('ai_wallet_ledger')->insert([
                    'tenant_id' => $hold->tenant_id,
                    'type' => 'deduction',
                    'amount' => -$caj,
                    'balance_after' => $wallet->ledgerBalance(),
                    'reference' => $hold->reference,
                    'description' => $this->huraianTolakan($description ?: ($hold->description ?: 'Penggunaan AI'), $pecahan),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $hold->update([
                'status' => AiCreditReservation::STATUS_SETTLED,
                'settled_amount' => $caj,
            ]);

            return $wallet->fresh();
        }));
    }

    /**
     * Lepaskan hold tanpa mengecaj — panggilan gagal atau dibatalkan.
     */
    public function release(AiCreditReservation $hold, string $reason = ''): void
    {
        $this->dalamTenant($hold->tenant_id, fn () => DB::transaction(function () use ($hold, $reason) {
            $hold = AiCreditReservation::query()->lockForUpdate()->find($hold->id);
            if ($hold === null || $hold->status !== AiCreditReservation::STATUS_HELD) {
                return;
            }

            $hold->update([
                'status' => AiCreditReservation::STATUS_RELEASED,
                'description' => mb_substr(trim(($hold->description ?? '').' — dilepas: '.$reason), 0, 255),
            ]);
        }));
    }

    /**
     * T-248: tarik balik kredit selepas refund — debit baki yang tinggal.
     * Baki tidak boleh jadi negatif; selebihnya dicatat dalam description.
     */
    public function tarikBalik(int $tenantId, float $amount, string $description = ''): AiCreditWallet
    {
        return $this->dalamTenant($tenantId, fn () => DB::transaction(function () use ($tenantId, $amount, $description) {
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
                'balance_after' => $wallet->ledgerBalance(),
                'reference' => null,
                'description' => $description ?: 'Refund kredit AI',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $wallet->fresh();
        }));
    }

    /**
     * Reset kuota bulanan
     */
    public function resetMonthlyQuota(int $tenantId, float $quota): AiCreditWallet
    {
        return $this->dalamTenant($tenantId, function () use ($tenantId, $quota) {
            $wallet = AiCreditWallet::forTenant($tenantId);
            $wallet->resetPeriod($quota);

            return $wallet->fresh();
        });
    }

    /**
     * Sejarah ledger
     */
    public function ledger(int $tenantId, int $limit = 50): array
    {
        if (! DB::getSchemaBuilder()->hasTable('ai_wallet_ledger')) {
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
        return $this->dalamTenant($tenantId, fn () => $this->usageSummaryDalamTenant($tenantId, $from, $to));
    }

    private function usageSummaryDalamTenant(int $tenantId, $from = null, $to = null): array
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
