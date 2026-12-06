<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Setting;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Invoicing\Models\InvoiceItem;
use App\Modules\Invoicing\Models\Receipt;
use App\Modules\Invoicing\Services\EInvoisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-242 Package B — real invoice PDF, issue/mark-paid transitions,
 * and non-null LHDN commodity codes.
 */
class InvoicePdfTest extends TestCase
{
    use RefreshDatabase, AksesTenant;

    protected $seed = true;

    private $u;
    private $t;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAkses();
        [$this->u, $this->t] = $this->daftar('pdf@inv.my', 'PDF Invoicing Sdn Bhd');
        $this->dalamTenant($this->t);
    }

    private function invois(array $ganti = [], int $itemCount = 1): Invoice
    {
        $inv = Invoice::create(array_merge([
            'customer_name' => 'Pelanggan PDF',
            'customer_email' => 'pelanggan@contoh.my',
            'billing_address' => "12, Jalan Melati\n50000 Kuala Lumpur",
            'issue_date' => '2026-11-01',
            'due_date' => '2026-12-01',
            'subtotal' => 100,
            'discount_total' => 5,
            'tax_total' => 6,
            'shipping_total' => 3,
            'grand_total' => 104,
            'amount_paid' => 0,
            'amount_outstanding' => 104,
            'notes' => 'Terima kasih.',
            'terms_conditions' => 'Bayar dalam 30 hari.',
            'status' => 'issued',
        ], $ganti));

        for ($i = 1; $i <= $itemCount; $i++) {
            InvoiceItem::create([
                'invoice_id' => $inv->id,
                'product_name' => "Produk {$i}",
                'product_sku' => "SKU-{$i}",
                'description' => "Huraian {$i}",
                'quantity' => 2,
                'unit_price' => 50,
                'discount_amount' => 5,
                'tax_percentage' => 6,
                'tax_amount' => 6,
                'line_total' => 104,
            ]);
        }

        return $inv;
    }

    // ===============================================================
    // PDF
    // ===============================================================

    public function test_muat_turun_pdf_mengembalikan_pdf_sah(): void
    {
        $inv = $this->invois();

        $res = $this->sebagai($this->u, $this->t)
            ->get("/api/v1/invoicing/invoices/{$inv->id}/download-pdf");

        $res->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertStringContainsString("Invois-{$inv->invoice_number}.pdf", (string) $res->headers->get('Content-Disposition'));
    }

    public function test_pdf_tanpa_item_tidak_ranap(): void
    {
        $inv = $this->invois(['subtotal' => 0, 'discount_total' => 0, 'tax_total' => 0, 'shipping_total' => 0, 'grand_total' => 0, 'amount_outstanding' => 0], 0);

        $res = $this->sebagai($this->u, $this->t)
            ->get("/api/v1/invoicing/invoices/{$inv->id}/download-pdf");

        $res->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
    }

    public function test_pdf_tenant_lain_ditolak(): void
    {
        $inv = $this->invois();

        [$u2, $t2] = $this->daftar('lain@inv.my', 'PDF Tenant Lain Sdn Bhd');

        // Tenant-scoped route binding hides the record (404) before the
        // controller's ownership check (403) can run — both deny access.
        $res = $this->sebagai($u2, $t2)
            ->get("/api/v1/invoicing/invoices/{$inv->id}/download-pdf");

        $this->assertContains($res->status(), [403, 404], 'Tenant lain tidak sepatutnya dapat PDF invois ini.');
        $this->assertStringNotContainsString('%PDF', (string) $res->getContent());
    }

    // ===============================================================
    // ISSUE / MARK PAID
    // ===============================================================

    public function test_hantar_invois_draf_jadi_issued(): void
    {
        $inv = $this->invois(['status' => 'draft', 'issue_date' => null]);

        $res = $this->sebagai($this->u, $this->t)
            ->postJson("/api/v1/invoicing/invoices/{$inv->id}/issue");

        $res->assertOk()->assertJsonPath('success', true);
        $inv->refresh();
        $this->assertSame('issued', $inv->status);
        $this->assertSame(now()->toDateString(), $inv->issue_date->toDateString());
    }

    public function test_hantar_invois_status_lain_ditolak(): void
    {
        $inv = $this->invois(['status' => 'paid']);

        $this->sebagai($this->u, $this->t)
            ->postJson("/api/v1/invoicing/invoices/{$inv->id}/issue")
            ->assertStatus(422);
    }

    public function test_tanda_dibayar_menyelesaikan_dan_cipta_resit(): void
    {
        $inv = $this->invois(['status' => 'issued', 'amount_paid' => 0, 'amount_outstanding' => 104]);

        $res = $this->sebagai($this->u, $this->t)
            ->postJson("/api/v1/invoicing/invoices/{$inv->id}/mark-paid");

        $res->assertOk()->assertJsonPath('success', true);
        $this->assertNotNull($res->json('data.receipt.receipt_number'));
        $inv->refresh();
        $this->assertSame(0.0, (float) $inv->amount_outstanding);
        $this->assertSame('paid', $inv->status);
        $this->assertSame(1, Receipt::withoutGlobalScope('tenant')->where('invoice_id', $inv->id)->count());
    }

    public function test_tanda_dibayar_kali_kedua_ditolak(): void
    {
        $inv = $this->invois(['status' => 'issued', 'amount_paid' => 0, 'amount_outstanding' => 104]);

        $this->sebagai($this->u, $this->t)
            ->postJson("/api/v1/invoicing/invoices/{$inv->id}/mark-paid")
            ->assertOk();

        $this->asOwner()->postJson("/api/v1/invoicing/invoices/{$inv->id}/mark-paid")->assertStatus(422);
    }

    /** Re-authenticate the owner so a second request hits a clean guard state. */
    private function asOwner()
    {
        $this->flushSession();
        $this->app->forgetScopedInstances();

        return $this->sebagai($this->u, $this->t);
    }

    // ===============================================================
    // e-Invois commodity code
    // ===============================================================

    public function test_commodity_cd_tidak_pernah_null(): void
    {
        $inv = $this->invois();

        // Tanpa produk & tanpa override → default config.
        $lines = $this->lineItems($inv);
        $this->assertNotEmpty($lines);
        foreach ($lines as $line) {
            $this->assertNotNull($line['commodityCd']);
            $this->assertNotSame('', $line['commodityCd']);
            $this->assertNotNull($line['unitCode']);
        }
        $this->assertSame(config('invoicing.einvois.default_commodity_code', '022'), $lines[0]['commodityCd']);
    }

    public function test_commodity_cd_guna_overrid_item(): void
    {
        $item = Item::create(['sku' => 'SKU-C', 'name' => 'Barang', 'uom' => 'kg']);
        $item->attributes = ['commodity_code' => '441'];
        $item->save();

        $inv = $this->invois();
        $inv->items()->update(['product_id' => $item->id]);

        $lines = $this->lineItems($inv->fresh());
        $this->assertSame('441', $lines[0]['commodityCd']);
        $this->assertSame('KGM', $lines[0]['unitCode']);
    }

    private function lineItems(Invoice $inv): array
    {
        $svc = app(EInvoisService::class);
        $m = new \ReflectionMethod(EInvoisService::class, 'buildLineItems');
        $m->setAccessible(true);

        return $m->invoke($svc, $inv->load('items.product'));
    }
}
