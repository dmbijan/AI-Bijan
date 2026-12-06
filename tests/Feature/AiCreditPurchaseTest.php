<?php

namespace Tests\Feature;

use App\Modules\AIGateway\Models\AiCreditPackage;
use App\Modules\AIGateway\Models\AiCreditReservation;
use App\Modules\AIGateway\Models\AiCreditWallet;
use App\Modules\AIGateway\Services\CreditPurchaseService;
use App\Modules\AIGateway\Services\WalletService;
use App\Modules\Billing\Models\BillingCharge;
use App\Modules\Billing\Services\ChipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-248: kredit AI hanya masuk selepas bayaran CHIP disahkan;
 * reserve-then-settle menghalang dua permintaan membelanjakan baki sama.
 */
class AiCreditPurchaseTest extends TestCase
{
    use RefreshDatabase, AksesTenant;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth');
        $this->setUpAkses();
        $this->app->instance(ChipService::class, ChipService::denganKunci('kunci-ujian', 'brand-ujian'));
        \Illuminate\Support\Facades\Http::fake([
            '*/purchases/' => \Illuminate\Support\Facades\Http::response([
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
}
