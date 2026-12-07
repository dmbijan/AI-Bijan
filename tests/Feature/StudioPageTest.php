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

    public function test_app_lands_on_studio(): void
    {
        // T-254: social-media focus — /app (after login) opens Studio.
        $this->get('/app')->assertRedirect('/app/studio');
    }

    public function test_sidebar_keeps_only_social_media_menus(): void
    {
        // T-254: ERP menus are hidden from navigation (still reachable by URL).
        $html = $this->get('/app/studio')->assertOk()->getContent();

        foreach (['Studio AI Bijan', 'Content Studio', 'Social Accounts', 'AI Gateway'] as $label) {
            $this->assertStringContainsString('>' . $label . '<', $html);
        }
        foreach (['B-POS', 'CRM', 'Invois', 'Command Centre', 'Marketplace', 'HRMS'] as $label) {
            $this->assertStringNotContainsString('<span class="nav-label">' . $label . '</span>', $html);
        }
        $this->get('/app/crm')->assertOk(); // hidden, not deleted
    }

    public function test_navigasi_ada_pautan_studio(): void
    {
        $this->get('/app/studio')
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

    public function test_skrip_penjana_disambung_ke_gateway(): void
    {
        // Fasa 2: setiap butang "Jana" mesti panggil laluan chat sebenar,
        // bukan sekadar toast "belum disambung".
        $js = file_get_contents(public_path('js/studio-ui.js'));

        $this->assertStringContainsString("/api/v1/ai-gateway/chat", $js);
        $this->assertStringContainsString('ALAT_JANA', $js);
        $this->assertStringContainsString('content_creator', $js);
        $this->assertStringNotContainsString('belum disambung', $js);
    }

    public function test_css_hasil_teks_ada(): void
    {
        $css = file_get_contents(public_path('assets/studio.css'));
        $this->assertStringContainsString('.st-teks', $css);
    }
}
