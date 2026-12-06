<?php

namespace Tests\Feature;

use App\Support\WhatsApp\PautanWhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/** Fasa 1.5a — pautan wa.me (tiada mesej dihantar oleh sistem). Resit POS dikeluarkan T-247. */
class PautanWhatsAppTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected $seed = true;

    #[Test]
    public function nombor_malaysia_dinormalkan(): void
    {
        $this->assertSame('60123456789', PautanWhatsApp::nombor('012-345 6789'));
        $this->assertSame('60123456789', PautanWhatsApp::nombor('+60 12-345 6789'));
        $this->assertSame('60123456789', PautanWhatsApp::nombor('0060123456789'));
        $this->assertSame('60123456789', PautanWhatsApp::nombor('123456789'));
        $this->assertSame('6591234567', PautanWhatsApp::nombor('+65 9123 4567'));
        $this->assertNull(PautanWhatsApp::nombor('abc'));
        $this->assertNull(PautanWhatsApp::nombor('123'));
    }

    #[Test]
    public function laporan_ejen_ke_whatsapp(): void
    {
        $this->setUpAkses();
        [$u, $t] = $this->daftar('kedai@bunga.my', 'Kedai Bunga Sari');

        $r = $this->sebagai($u, $t)->postJson('/api/v1/ai-agents/whatsapp-pautan', ['teks' => "*Tutup kedai*\nJualan: RM 10.00"])->assertOk();

        $this->assertSame('https://wa.me/?text='.rawurlencode("*Tutup kedai*\nJualan: RM 10.00"), $r->json('url'));
    }
}
