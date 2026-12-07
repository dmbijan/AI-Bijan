<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T-253: halaman Studio AI Bijan (/app/studio).
 *
 * Halaman ini satu halaman dengan tab alat. Penjana (imej/video/audio) belum
 * disambung; yang diuji di sini ialah laluan hidup, tab/tool utama, pautan
 * navigasi, dan aset CSS/JS dimuatkan. Panggilan chat Pembantu AI menggunakan
 * API yang sudah diuji di AiGatewayTest.
 */
class StudioPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_studio_dipaparkan(): void
    {
        $this->get('/app/studio')
            ->assertOk()
            ->assertSee('Studio AI Bijan')
            ->assertSee('Kad Produk')
            ->assertSee('Drama Bersiri')
            ->assertSee('AI Assistant')
            ->assertSee('st-page', false)
            ->assertSee('/assets/studio.css', false)
            ->assertSee('js/studio-ui.js', false);
    }

    public function test_semua_alat_ada_pane(): void
    {
        $res = $this->get('/app/studio')->assertOk();

        foreach ([
            'kad', 'imej', 'poster', 'sheet', 'story', 'komik', 'storyboard',
            'dialog', 'stitch', 'master', 'cinema', 'clone', 'voiceover',
            'muzik', 'assistant', 'galeri',
        ] as $pane) {
            $res->assertSee('id="p-' . $pane . '"', false);
        }
    }

    public function test_navigasi_ada_pautan_studio(): void
    {
        $this->get('/app')
            ->assertOk()
            ->assertSee('Studio AI Bijan')
            ->assertSee('href="/app/studio"', false);
    }

    public function test_sembang_pembantu_ai_ke_gateway(): void
    {
        $this->get('/app/studio')
            ->assertOk()
            ->assertSee('js/studio-ui.js', false)
            ->assertSee('stMesej', false)
            ->assertSee('stHantar', false);
    }

    public function test_modul_lain_masih_hidup(): void
    {
        $this->get('/app/ai')->assertOk()->assertSee('Ruang Kerja AI');
        $this->get('/app/ai-gateway')->assertOk()->assertSee('AI Gateway');
    }
}
