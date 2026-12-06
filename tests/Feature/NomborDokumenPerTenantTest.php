<?php

namespace Tests\Feature;

use App\Modules\Invoicing\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * Nombor dokumen unik per syarikat: syarikat kedua mesti mula dari nombor sendiri,
 * bukan gagal kerana nombor yang sama sudah dipakai syarikat pertama.
 *
 * T-247: bahagian kaunter POS dikeluarkan — B-POS yang memegang POS, jadi
 * semakan nombor dokumen kini guna invois sahaja.
 */
class NomborDokumenPerTenantTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAkses();
    }

    private function keluarInvois($t): string
    {
        $this->dalamTenant($t);
        $i = Invoice::create(['tenant_id' => $t->id, 'customer_name' => 'Pelanggan', 'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(), 'subtotal' => 10, 'tax_total' => 0, 'grand_total' => 10,
            'amount_paid' => 0, 'status' => 'draft', 'currency' => 'MYR']);

        return (string) $i->invoice_number;
    }

    #[Test]
    public function dua_syarikat_boleh_keluarkan_nombor_invois_serentak(): void
    {
        [$ua, $ta] = $this->daftar('a@kedai.my', 'Kedai A');
        [$ub, $tb] = $this->daftar('b@kedai.my', 'Kedai B');

        $noA = $this->keluarInvois($ta);
        $noB = $this->keluarInvois($tb);

        $this->assertNotEmpty($noA);
        $this->assertNotEmpty($noB);
        // Setiap syarikat mula dari nombor sendiri (bukan nombor 2 kerana A sudah guna 1).
        $this->assertSame($noA, $noB);
        // Invois kedua syarikat A terus nombor berikutnya, bukan bertindih dengan B.
        $this->assertNotSame($noA, $this->keluarInvois($ta));

        // Kaunter tetap boleh berniaga melalui B-POS: akaun B-POS boleh dibuka (tidak tersekat).
        $this->sebagai($ub, $tb)->getJson('/api/v1/pos-bpos/gift-cards')->assertOk();
    }
}
