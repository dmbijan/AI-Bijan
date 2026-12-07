<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Modules\AIGateway\Models\AiCreditWallet;
use App\Modules\AIGateway\Services\WalletService;
use App\Modules\Billing\Models\BillingCharge;
use App\Modules\Billing\Models\BillingSubscription;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Entitlement\Services\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-248: dompet kredit mesti benar-benar berkurang bila AI digunakan, dan
 * kuota bulanan plan mesti sampai ke dompet.
 *
 * Bug asal: `deduct()` hanya menolak `balance` bila kuota habis. Apabila
 * kuota plan yang dipakai, `balance` kekal dan baris ledger menulis baki
 * lama — jadi pelanggan nampak "tiada caj" walaupun kredit sudah dibelanjakan.
 */
class AiWalletSpendTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    private int $tenantId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAkses();

        [, $tenant] = $this->daftar('wallet@ujian.test', 'Syarikat Wallet');
        $this->tenantId = $tenant->id;
        $this->dalamTenant($tenant);
    }

    private function plan(string $code, int $kredit, float $harga = 88): Plan
    {
        return Plan::updateOrCreate(['code' => $code], [
            'name' => ucfirst($code),
            'max_users' => 5,
            'max_locations' => 1,
            'storage_mb' => 1024,
            'ai_credits_monthly' => $kredit,
            'price_monthly' => $harga,
            'is_active' => true,
            'modules' => ['*'],
        ]);
    }

    // ===== Tolakan sebenar =====

    public function test_penggunaan_kuota_mengurangkan_baki_efektif_dan_ledger_jujur(): void
    {
        $svc = app(WalletService::class);
        $svc->resetMonthlyQuota($this->tenantId, 1000);

        $sebelum = AiCreditWallet::forTenant($this->tenantId)->effectiveBalance();
        $this->assertSame(1000.0, $sebelum);

        $w = $svc->deduct($this->tenantId, 7, 'Penggunaan AI: ujian');

        // Kuota dipakai dahulu — `balance` kekal, tetapi baki efektif turun.
        $this->assertSame(0.0, (float) $w->balance);
        $this->assertSame(7.0, (float) $w->used_this_period);
        $this->assertSame(993.0, $w->effectiveBalance());

        $baris = DB::table('ai_wallet_ledger')->where('tenant_id', $this->tenantId)->latest('id')->first();

        // Baris ledger MESTI menunjukkan baki selepas caj, bukan baki top-up lama.
        $this->assertSame(-7.0, (float) $baris->amount);
        $this->assertSame(993.0, (float) $baris->balance_after, 'balance_after mesti baki efektif selepas caj.');
        $this->assertStringContainsString('kuota 7', $baris->description);
    }

    public function test_ledger_menyebut_pecahan_kuota_dan_top_up(): void
    {
        $svc = app(WalletService::class);
        $svc->resetMonthlyQuota($this->tenantId, 10);
        $svc->topUp($this->tenantId, 100);

        $w = $svc->deduct($this->tenantId, 25, 'Penggunaan AI: campur');

        $this->assertSame(10.0, (float) $w->used_this_period);
        $this->assertSame(85.0, (float) $w->balance);
        $this->assertSame(85.0, $w->effectiveBalance());

        $baris = DB::table('ai_wallet_ledger')->where('tenant_id', $this->tenantId)->latest('id')->first();

        $this->assertSame(85.0, (float) $baris->balance_after);
        $this->assertStringContainsString('kuota 10', $baris->description);
        $this->assertStringContainsString('top-up 15', $baris->description);
    }

    public function test_top_up_menulis_baki_efektif(): void
    {
        $svc = app(WalletService::class);
        $svc->resetMonthlyQuota($this->tenantId, 500);
        $svc->deduct($this->tenantId, 20, 'guna');
        $svc->topUp($this->tenantId, 50);

        $baris = DB::table('ai_wallet_ledger')->where('tenant_id', $this->tenantId)->latest('id')->first();

        $this->assertSame(50.0, (float) $baris->amount);
        $this->assertSame(530.0, (float) $baris->balance_after);
    }

    // ===== Kuota plan =====

    public function test_tukar_plan_memberi_kuota_bulanan_ke_wallet(): void
    {
        $plan = $this->plan('starter', 50000);

        app(EntitlementService::class)->tukarPlan($this->tenantId, $plan->id);

        $w = AiCreditWallet::forTenant($this->tenantId);

        $this->assertSame(50000.0, (float) $w->period_quota);
        $this->assertSame(0.0, (float) $w->used_this_period);
        $this->assertSame(50000.0, $w->effectiveBalance());
        $this->assertSame(1, DB::table('ai_wallet_ledger')
            ->where('tenant_id', $this->tenantId)->where('type', 'reset')->count());
    }

    public function test_tukar_plan_naik_tidak_memadam_penggunaan_semasa(): void
    {
        $starter = $this->plan('starter', 100);
        $growth = $this->plan('growth', 1000, 388);

        $svc = app(EntitlementService::class);
        $svc->tukarPlan($this->tenantId, $starter->id);

        app(WalletService::class)->deduct($this->tenantId, 80, 'guna sebelum naik');

        $svc->tukarPlan($this->tenantId, $growth->id);

        $w = AiCreditWallet::forTenant($this->tenantId);

        $this->assertSame(1000.0, (float) $w->period_quota);
        $this->assertSame(80.0, (float) $w->used_this_period, 'Penggunaan bulan ini tidak boleh direset oleh naik plan.');
        $this->assertSame(920.0, $w->effectiveBalance());
    }

    public function test_reset_bulanan_mengambil_kuota_daripada_plan_semasa(): void
    {
        $starter = $this->plan('starter', 100);
        $growth = $this->plan('growth', 1000, 388);

        app(EntitlementService::class)->tukarPlan($this->tenantId, $starter->id);
        app(WalletService::class)->deduct($this->tenantId, 60, 'guna');

        // Plan dinaikkan terus di `tenants.plan_id` (cth. oleh Super Admin),
        // kemudian cron reset berjalan.
        DB::table('tenants')->where('id', $this->tenantId)->update(['plan_id' => $growth->id]);

        $w = app(WalletService::class)->syncPlanQuota($this->tenantId, null, resetPeriod: true);

        $this->assertSame(1000.0, (float) $w->period_quota, 'Reset mesti baca `plans.ai_credits_monthly`, bukan nilai lama.');
        $this->assertSame(0.0, (float) $w->used_this_period);
    }

    public function test_tenant_percubaan_tiada_kuota(): void
    {
        $w = AiCreditWallet::forTenant($this->tenantId);

        // Plan percubaan live = 0 kredit. Dompet wujud tetapi kosong.
        $this->assertSame(0.0, (float) $w->period_quota);
        $this->assertSame(0.0, $w->effectiveBalance());

        $this->expectException(\RuntimeException::class);
        app(WalletService::class)->deduct($this->tenantId, 1, 'tiada baki');
    }

    // ===== Bayaran langganan =====

    public function test_bayaran_langganan_naik_plan_dan_kredit_token_masuk_wallet(): void
    {
        $growth = $this->plan('growth', 500000, 388);
        $this->assertNotNull($growth);

        $langganan = BillingSubscription::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenantId,
            'plan_code' => 'growth',
            'status' => BillingSubscription::STATUS_PENDING,
            'amount' => 443,
            'currency' => 'MYR',
            'billing_cycle' => 'monthly',
        ]);

        $cas = BillingCharge::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenantId,
            'billing_subscription_id' => $langganan->id,
            'chip_purchase_id' => 'purch_bayar_1',
            'kind' => BillingCharge::KIND_SUBSCRIPTION,
            'period_key' => now()->format('Y-m'),
            'amount' => 443,
            'currency' => 'MYR',
            'status' => BillingCharge::STATUS_PENDING,
            'chip_payload' => [
                'pecahan' => ['langganan' => 388, 'token' => 55, 'pakej_token' => 't60m'],
            ],
        ]);

        $this->assertTrue(app(BillingService::class)->aktifkanSelepasBayaran($cas));

        // Plan naik, status tenant aktif.
        $this->assertSame($growth->id, (int) DB::table('tenants')->where('id', $this->tenantId)->value('plan_id'));
        $this->assertSame('active', DB::table('tenants')->where('id', $this->tenantId)->value('status'));

        $w = AiCreditWallet::forTenant($this->tenantId);

        // Kuota plan + kredit pakej token (RM55 → 5,500 kredit).
        $this->assertSame(500000.0, (float) $w->period_quota);
        $this->assertSame(5500.0, (float) $w->balance);
        $this->assertSame(1, DB::table('ai_wallet_ledger')
            ->where('tenant_id', $this->tenantId)->where('type', 'top_up')->count());
    }

    public function test_bayaran_kedua_tidak_menambah_kredit_dua_kali(): void
    {
        $this->plan('growth', 500000, 388);

        $langganan = BillingSubscription::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenantId,
            'plan_code' => 'growth',
            'status' => BillingSubscription::STATUS_PENDING,
            'amount' => 443,
            'currency' => 'MYR',
        ]);

        $cas = BillingCharge::withoutGlobalScope('tenant')->create([
            'tenant_id' => $this->tenantId,
            'billing_subscription_id' => $langganan->id,
            'chip_purchase_id' => 'purch_bayar_2',
            'kind' => BillingCharge::KIND_SUBSCRIPTION,
            'period_key' => now()->format('Y-m'),
            'amount' => 443,
            'currency' => 'MYR',
            'status' => BillingCharge::STATUS_PENDING,
            'chip_payload' => ['pecahan' => ['langganan' => 388, 'token' => 55]],
        ]);

        $billing = app(BillingService::class);
        $this->assertTrue($billing->aktifkanSelepasBayaran($cas));
        $this->assertFalse($billing->aktifkanSelepasBayaran($cas->fresh()));

        $w = AiCreditWallet::forTenant($this->tenantId);
        $this->assertSame(5500.0, (float) $w->balance, 'Webhook berulang tidak boleh mengkredit dua kali.');
    }
}
