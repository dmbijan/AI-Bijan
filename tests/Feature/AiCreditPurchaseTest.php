<?php

namespace Tests\Feature;

use App\Modules\AIGateway\Models\AiCreditReservation;
use App\Modules\AIGateway\Models\AiCreditWallet;
use App\Modules\AIGateway\Services\CreditPurchaseService;
use App\Modules\AIGateway\Services\WalletService;
use App\Modules\Billing\Models\BillingCharge;
use App\Modules\Billing\Services\ChipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-248: kredit AI hanya masuk selepas bayaran CHIP disahkan;
 * reserve-then-settle menghalang dua permintaan membelanjakan baki sama.
 */
class AiCreditPurchaseTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth');
        $this->setUpAkses();
        $this->app->instance(ChipService::class, ChipService::denganKunci('kunci-ujian', 'brand-ujian'));
        Http::fake([
            '*/purchases/' => Http::response([
                'id' => 'purch-1',
                'checkout_url' => 'https://gate.chip-in.asia/p/purch-1/',
                'status' => 'created',
            ], 201),
        ]);
    }

    public function test_pakej_lalai_wujud_dan_kredit_masuk_selepas_bayaran(): void
    {
        [, $tenant] = $this->daftar('beli@ujian.test', 'Syarikat Beli');
        $this->dalamTenant($tenant);

        $svc = app(CreditPurchaseService::class);
        $this->assertNotEmpty($svc->pakejAktif());

        $hasil = $svc->ciptaInvois($tenant->id, 'starter-rm50', 'beli@ujian.test', 'Beli');
        $cas = $hasil['charge'];
        $this->assertSame(BillingCharge::KIND_TOPUP, $cas->kind);
        $this->assertSame('50.00', (string) $cas->amount);
        $this->assertSame(0.0, (float) AiCreditWallet::forTenant($tenant->id)->balance, 'Belum bayar — baki mesti 0.');

        $this->assertTrue($svc->kreditkanSelepasBayaran($cas->fresh()));
        $this->assertSame(5000.0, (float) AiCreditWallet::forTenant($tenant->id)->fresh()->balance);

        // Idempoten: webhook berulang tidak menambah dua kali.
        $this->assertFalse($svc->kreditkanSelepasBayaran($cas->fresh()));
        $this->assertSame(5000.0, (float) AiCreditWallet::forTenant($tenant->id)->fresh()->balance);
    }

    public function test_refund_tarik_balik_kredit(): void
    {
        [, $tenant] = $this->daftar('refund@ujian.test', 'Syarikat Refund');
        $this->dalamTenant($tenant);

        $svc = app(CreditPurchaseService::class);
        $cas = $svc->ciptaInvois($tenant->id, 'starter-rm50', 'refund@ujian.test')['charge'];
        $svc->kreditkanSelepasBayaran($cas->fresh());

        $svc->tarikBalikKredit($cas->fresh());

        $this->assertSame(0.0, (float) AiCreditWallet::forTenant($tenant->id)->fresh()->balance);
        $this->assertSame(1, DB::table('ai_wallet_ledger')->where('tenant_id', $tenant->id)->where('type', 'refund')->count());
    }

    public function test_reserve_halang_belanja_baki_sama_dua_kali(): void
    {
        [, $tenant] = $this->daftar('reserve@ujian.test', 'Syarikat Reserve');
        $this->dalamTenant($tenant);

        $wallet = app(WalletService::class);
        $wallet->topUp($tenant->id, 100);

        $holdA = $wallet->reserve($tenant->id, 80, 'ujian A');
        $holdB = $wallet->reserve($tenant->id, 80, 'ujian B');

        $this->assertNotNull($holdA);
        $this->assertNull($holdB, 'Hold kedua mesti ditolak — baki telah ditahan.');
        $this->assertSame(20.0, $wallet->available($tenant->id));

        $wallet->settle($holdA, 60, 'sebenar 60');
        $this->assertSame(40.0, (float) AiCreditWallet::forTenant($tenant->id)->fresh()->balance);
        $this->assertSame(AiCreditReservation::STATUS_SETTLED, $holdA->fresh()->status);
    }

    public function test_laluan_pakej_dan_checkout_cipta_invois(): void
    {
        [$owner, $tenant] = $this->daftar('beli-ui@ujian.test', 'Syarikat Beli UI');
        $this->sebagai($owner, $tenant);
        $this->dalamTenant($tenant);

        $this->getJson('/api/v1/ai-gateway/credits/packages')->assertOk()
            ->assertJsonPath('data.0.code', 'starter-rm50')
            ->assertJsonPath('data.0.price', '50.00')
            ->assertJsonPath('data.0.credits', 5000)
            ->assertJsonMissingPath('data.0.supplier_cost');

        $res = $this->postJson('/api/v1/ai-gateway/credits/checkout', [
            'package_code' => 'starter-rm50',
            'email' => 'beli-ui@ujian.test',
            'name' => 'Beli UI',
        ])->assertCreated();

        $this->assertNotEmpty($res->json('data.checkout_url'));
        $this->assertSame('50.00', $res->json('data.amount'));

        $cas = BillingCharge::withoutGlobalScope('tenant')->findOrFail($res->json('data.charge_id'));
        $this->assertSame(BillingCharge::KIND_TOPUP, $cas->kind);
        $this->assertSame($tenant->id, (int) $cas->tenant_id);
    }

    public function test_checkout_pakej_tidak_wujud_pulang_422(): void
    {
        [$owner, $tenant] = $this->daftar('salah@ujian.test', 'Syarikat Salah');
        $this->sebagai($owner, $tenant);
        $this->dalamTenant($tenant);

        $this->postJson('/api/v1/ai-gateway/credits/checkout', [
            'package_code' => 'tiada-pakej',
            'email' => 'salah@ujian.test',
        ])->assertStatus(422);
    }

    public function test_release_pulangkan_hold(): void
    {
        [, $tenant] = $this->daftar('release@ujian.test', 'Syarikat Release');
        $this->dalamTenant($tenant);

        $wallet = app(WalletService::class);
        $wallet->topUp($tenant->id, 100);

        $hold = $wallet->reserve($tenant->id, 100, 'ujian');
        $this->assertSame(0.0, $wallet->available($tenant->id));

        $wallet->release($hold, 'provider gagal');

        $this->assertSame(100.0, $wallet->available($tenant->id));
        $this->assertSame(100.0, (float) AiCreditWallet::forTenant($tenant->id)->fresh()->balance);
    }

    /**
     * Regresi T-248: webhook CHIP berjalan TANPA pengguna log masuk, jadi
     * TenantContext kosong. Sebelum ini `AiCreditWallet` menolak cipta rekod
     * ("Rekod tenant tidak boleh dicipta tanpa tenant aktif") dan pelanggan
     * yang sudah bayar tidak menerima kredit. Dompet mesti kredit sendiri,
     * bukan bergantung pada konteks permintaan.
     */
    public function test_webhook_bayar_tanpa_konteks_tenant_tetap_kredit_dompet(): void
    {
        [, $tenant] = $this->daftar('webhook@ujian.test', 'Syarikat Webhook');
        $this->dalamTenant($tenant);

        $svc = app(CreditPurchaseService::class);
        $cas = $svc->ciptaInvois($tenant->id, 'starter-rm50', 'webhook@ujian.test')['charge'];

        // Tiru webhook: tiada permintaan HTTP, tiada sesi, tiada tenant aktif.
        app(\App\Support\Tenancy\TenantContext::class)->clear();
        $this->assertFalse(app(\App\Support\Tenancy\TenantContext::class)->has());

        $this->assertTrue($svc->kreditkanSelepasBayaran($cas->fresh()));

        // Baki dibaca melalui scope tenant yang betul.
        $this->dalamTenant($tenant);
        $this->assertSame(5000.0, (float) AiCreditWallet::forTenant($tenant->id)->fresh()->balance);
        $this->assertSame(1, DB::table('ai_wallet_ledger')
            ->where('tenant_id', $tenant->id)->where('type', 'top_up')->count());
    }

    /** Konteks asal pengguna lain tidak boleh bocor ke dalam transaksi tenant tersebut. */
    public function test_webhook_untuk_tenant_lain_tidak_bocor_ke_tenant_semasa(): void
    {
        [, $lain] = $this->daftar('lain@ujian.test', 'Syarikat Lain');
        [, $sasaran] = $this->daftar('sasaran@ujian.test', 'Syarikat Sasaran');

        $this->dalamTenant($sasaran);
        $cas = app(CreditPurchaseService::class)
            ->ciptaInvois($sasaran->id, 'starter-rm50', 'sasaran@ujian.test')['charge'];

        // Permintaan sedang berjalan bagi pihak tenant LAIN.
        $this->dalamTenant($lain);
        app(CreditPurchaseService::class)->kreditkanSelepasBayaran($cas->fresh());

        // Konteks asal dipulihkan selepas transaksi.
        $this->assertSame($lain->id, app(\App\Support\Tenancy\TenantContext::class)->id());

        // Kredit masuk tenant sasaran, bukan tenant semasa.
        $this->assertSame(0.0, (float) AiCreditWallet::forTenant($lain->id)->fresh()?->balance);
        $ledgerSasaran = DB::table('ai_wallet_ledger')->where('tenant_id', $sasaran->id)->where('type', 'top_up')->count();
        $this->assertSame(1, $ledgerSasaran);
    }
}
