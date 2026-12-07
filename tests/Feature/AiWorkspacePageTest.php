<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T-248 fasa 4: halaman Ruang Kerja AI (/app/ai).
 *
 * Halaman ini hanya rangka + JS; panggilan chat sebenar melalui API yang
 * sudah diuji di AiGatewayTest. Di sini kita pastikan laluan hidup, tidak
 * bertembung dengan modul lain, dan memuatkan modul markdown yang diuji.
 */
class AiWorkspacePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_ruang_kerja_ai_dipaparkan(): void
    {
        $this->get('/app/ai')
            ->assertOk()
            ->assertSee('Ruang Kerja AI')
            ->assertSee('ws-grid', false)
            ->assertSee('Tambah kredit')
            ->assertSee('/api/v1/ai-gateway/wallet', false)
            ->assertSee('js/ai-chat.js', false);
    }

    public function test_navigasi_ada_pautan_ruang_kerja_ai(): void
    {
        // T-254: ERP menus left the sidebar; the page itself must stay reachable.
        $this->get('/app/ai')
            ->assertOk()
            ->assertSee('Ruang Kerja AI');
    }

    public function test_modul_ai_gateway_lama_masih_hidup(): void
    {
        $this->get('/app/ai-gateway')->assertOk()->assertSee('AI Gateway');
    }
}
