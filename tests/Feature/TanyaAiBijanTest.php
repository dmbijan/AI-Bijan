<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * Fasa 1.7 — "Tanya AI Bijan": soalan BM dijawab daripada data sebenar melalui alat ejen.
 *
 * T-247: soalan jualan/tutup kedai dikeluarkan bersama kaunter POS AI Bijan;
 * B-POS yang pegang jualan. Tinggal stok, hutang dan carian pelanggan.
 */
class TanyaAiBijanTest extends TestCase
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
        [$u, $t] = $this->daftar('kedai@bunga.my', 'Kedai Bunga');
        $http = $this->sebagai($u, $t);
        $http->postJson('/api/v1/ai-agents/tools/run', ['tool' => 'penyediaan.sediakan_kedai', 'params' => ['nama_kedai' => 'Kedai Bunga', 'menu' => "Ros 25, 0\nTulip 38"]])->assertOk();

        return [$u, $t, $http];
    }

    private function tanya($http, string $s)
    {
        return $http->postJson('/api/v1/ai-agents/tanya', ['soalan' => $s])->assertOk();
    }

    #[Test]
    public function stok_dan_hutang(): void
    {
        [, , $http] = $this->sedia();

        $this->assertStringContainsString('Ros (baki 0)', $this->tanya($http, 'stok apa nak habis?')->json('jawapan'));
        $this->assertStringContainsString('Tiada invois lewat bayar', $this->tanya($http, 'siapa belum bayar?')->json('jawapan'));
    }

    #[Test]
    public function carian_pelanggan_dijawab(): void
    {
        [, , $http] = $this->sedia();

        $this->assertStringContainsString('Tiada pelanggan sepadan', $this->tanya($http, 'cari pelanggan Ali')->json('jawapan'));
    }

    #[Test]
    public function soalan_tidak_difahami_dijawab_jujur(): void
    {
        [, , $http] = $this->sedia();

        $r = $this->tanya($http, 'cuaca esok macam mana');
        $this->assertFalse($r->json('faham'));
        $this->assertStringContainsString('belum faham', $r->json('jawapan'));
    }
}
