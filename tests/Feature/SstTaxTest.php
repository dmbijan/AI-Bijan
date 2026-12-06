<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/** FIN-010 Cukai SST: kod bertarikh, pengiraan, tempoh 2 bulan, draf SST-02. */
class SstTaxTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAkses();
    }

    private function sedia(): array
    {
        [$u, $t] = $this->daftar('cukai@bunga.my', 'Kedai Bunga Sari');

        return [$u, $t, $this->sebagai($u, $t)];
    }

    /** Satu invois bertanda $status dengan baris bercukai $kod. */
    private function invois($t, string $status, array $baris): void
    {
        $inv = DB::table('invoices')->insertGetId(['tenant_id' => $t->id, 'invoice_number' => 'INV-'.$status.'-'.uniqid(),
            'status' => $status, 'issue_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        foreach ($baris as $b) {
            DB::table('invoice_items')->insert(['invoice_id' => $inv, 'product_name' => $b['nama'], 'quantity' => 1,
                'unit_price' => $b['harga'], 'tax_percentage' => $b['kadar'] ?? 0, 'tax_amount' => $b['cukai'],
                'line_total' => $b['harga'] + $b['cukai'], 'tax_code' => $b['kod'], 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    #[Test]
    public function kod_lalai_disemai_dan_pengiraan_eksklusif_inklusif(): void
    {
        [, , $http] = $this->sedia();
        $kod = collect($http->getJson('/api/v1/finance/tax-codes')->assertOk()->json('data'))->pluck('code')->all();
        $this->assertEqualsCanonicalizing(['ST10', 'ST5', 'SV6', 'SV8', 'EX', 'NT'], $kod);

        $http->postJson('/api/v1/finance/tax/calculate', ['amount' => 100, 'code' => 'SV8'])->assertOk()
            ->assertJsonPath('data.tax', 8)->assertJsonPath('data.gross', 108);
        $r = $http->postJson('/api/v1/finance/tax/calculate', ['amount' => 108, 'code' => 'SV8', 'inclusive' => true])->assertOk()->json('data');
        $this->assertEquals(100.0, $r['taxable']);
        $this->assertEquals(8.0, $r['tax']);
        // Pembundaran ke sen: 33.33 × 6% = 1.9998 → 2.00
        $this->assertEquals(2.0, $http->postJson('/api/v1/finance/tax/calculate', ['amount' => 33.33, 'code' => 'SV6'])->json('data.tax'));
    }

    #[Test]
    public function kod_ikut_tarikh_berkuat_kuasa_dan_tempoh_baharu_menutup_tempoh_lama(): void
    {
        [, , $http] = $this->sedia();
        // SV8 bermula 1/3/2024: sebelum itu tidak sah.
        $http->postJson('/api/v1/finance/tax/calculate', ['amount' => 100, 'code' => 'SV8', 'date' => '2024-02-29'])->assertStatus(422);

        // Kadar baharu untuk ST5 dari 1/1/2027.
        $http->postJson('/api/v1/finance/tax-codes', ['code' => 'ST5', 'name' => 'Cukai jualan 5% (semakan)', 'type' => 'sales', 'rate' => 7, 'effective_from' => '2027-01-01'])->assertCreated();
        $this->assertEquals(5.0, $http->postJson('/api/v1/finance/tax/calculate', ['amount' => 100, 'code' => 'ST5', 'date' => '2026-12-31'])->json('data.tax'));
        $this->assertEquals(7.0, $http->postJson('/api/v1/finance/tax/calculate', ['amount' => 100, 'code' => 'ST5', 'date' => '2027-01-01'])->json('data.tax'));
        $lama = collect($http->getJson('/api/v1/finance/tax-codes')->json('data'))->first(fn ($k) => $k['code'] === 'ST5' && (float) $k['rate'] === 5.0);
        $this->assertStringStartsWith('2026-12-31', $lama['effective_to']);

        $http->postJson('/api/v1/finance/tax-codes', ['code' => 'EX2', 'name' => 'X', 'type' => 'exempt', 'rate' => 6, 'effective_from' => '2026-01-01'])->assertStatus(422);
    }

    #[Test]
    public function tempoh_dua_bulan_ikut_bulan_mula_kitaran_dan_tarikh_akhir_hantar(): void
    {
        [, , $http] = $this->sedia();
        $http->getJson('/api/v1/finance/tax/period?date=2026-10-15')->assertOk()
            ->assertJsonPath('data.from', '2026-09-01')->assertJsonPath('data.to', '2026-10-31')->assertJsonPath('data.due', '2026-11-30');

        $http->putJson('/api/v1/finance/tax-settings', ['period_start_month' => 2, 'sst_registration_no' => 'W10-1808-32000001'])->assertOk();
        $http->getJson('/api/v1/finance/tax/period?date=2026-10-15')->assertOk()
            ->assertJsonPath('data.from', '2026-10-01')->assertJsonPath('data.to', '2026-11-30')->assertJsonPath('data.due', '2026-12-31');
        $http->getJson('/api/v1/finance/tax/period?date=2027-01-20')->assertOk()
            ->assertJsonPath('data.from', '2026-12-01')->assertJsonPath('data.to', '2027-01-31');
    }

    #[Test]
    public function draf_sst02_mengira_invois_berkod_dan_baris_tanpa_kod_diberi_amaran(): void
    {
        [, $t, $http] = $this->sedia();
        // Invois dikeluarkan: SV6 dikumpul bersama, ST10 & EX ikut kod sendiri.
        $this->invois($t, 'issued', [
            ['nama' => 'Set makan', 'harga' => 50, 'cukai' => 3.0, 'kadar' => 6, 'kod' => 'SV6'],
            ['nama' => 'Servis', 'harga' => 200, 'cukai' => 12.0, 'kadar' => 6, 'kod' => 'SV6'],
            ['nama' => 'Hiasan meja', 'harga' => 100, 'cukai' => 10.0, 'kadar' => 10, 'kod' => 'ST10'],
            ['nama' => 'Air', 'harga' => 3, 'cukai' => 0.0, 'kod' => 'EX'],
        ]);
        // Baris ada cukai tetapi tiada kod → laporkan sebagai tidak bertanda.
        $this->invois($t, 'issued', [['nama' => 'Lama', 'harga' => 20, 'cukai' => 1.2, 'kadar' => 6, 'kod' => null]]);
        // Draf tidak dikira.
        $this->invois($t, 'draft', [['nama' => 'Draf', 'harga' => 999, 'cukai' => 59.94, 'kadar' => 6, 'kod' => 'SV6']]);

        $d = $http->getJson('/api/v1/finance/reports/sst-02?date='.now()->toDateString())->assertOk()->json('data');
        $ikut = collect($d['lines'])->keyBy('code');
        $this->assertEquals(250.0, $ikut['SV6']['taxable']);
        $this->assertEquals(15.0, $ikut['SV6']['tax']);
        $this->assertSame(2, $ikut['SV6']['invoice_lines']);
        $this->assertEquals(10.0, $ikut['ST10']['tax']);
        $this->assertEquals(0.0, $ikut['EX']['tax']);
        $this->assertEquals(10.0, $d['sales_tax']);
        $this->assertEquals(15.0, $d['service_tax']);
        $this->assertEquals(25.0, $d['total_tax_payable']);
        $this->assertSame(1, $d['untagged']['lines']);
        $this->assertEquals(1.2, $d['untagged']['tax']);
        $this->assertCount(2, $d['warnings']); // tiada no. pendaftaran + baris tanpa kod
    }

    #[Test]
    public function juruwang_tidak_boleh_ubah_kod_atau_lihat_sst02_dan_tenant_terasing(): void
    {
        [$u, $t, $http] = $this->sedia();
        $http->getJson('/api/v1/finance/tax-codes')->assertOk();
        $kasir = $this->jemput($u, $t, 'kasir@bunga.my', ['cashier']);
        $k = $this->sebagai($kasir, $t);
        $k->postJson('/api/v1/finance/tax-codes', ['code' => 'X1', 'name' => 'x', 'type' => 'sales', 'rate' => 1, 'effective_from' => '2026-01-01'])->assertForbidden();
        $k->getJson('/api/v1/finance/reports/sst-02')->assertForbidden();

        [$u2, $t2] = $this->daftar('lain@kedai.my', 'Kedai Lain');
        $lain = $this->sebagai($u2, $t2);
        // Tenant lain dapat set lalai sendiri, bukan kod tenant pertama.
        $this->assertCount(6, $lain->getJson('/api/v1/finance/tax-codes')->json('data'));
    }

    #[Test]
    public function kod_lalai_mesti_kod_sah(): void
    {
        [, , $http] = $this->sedia();
        $http->putJson('/api/v1/finance/tax-settings', ['default_tax_code' => 'SV6'])->assertOk()
            ->assertJsonPath('data.default_tax_code', 'SV6');
        $http->putJson('/api/v1/finance/tax-settings', ['default_tax_code' => 'TIADA'])->assertStatus(422);
    }
}
