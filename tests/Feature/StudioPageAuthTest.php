<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-253: tangkapan skrin untuk semakan visual halaman Studio ketika log masuk.
 * Ujian ini menulis HTML penuh ke storage/app/t253-studio/ supaya boleh
 * dibuka dengan pelayar tempatan (pelayan dev tidak memegang sesi login).
 */
class StudioPageAuthTest extends TestCase
{
    use RefreshDatabase, AksesTenant;

    public function test_rakam_halaman_studio_semasa_log_masuk(): void
    {
        $this->setUpAkses();
        [$user, $tenant] = $this->daftar('studio@ujian.test', 'Syarikat Studio');
        $this->dalamTenant($tenant);

        $html = $this->actingAs($user)->get('/app/studio')->assertOk()->getContent();

        $dir = storage_path('app/t253-studio');
        @mkdir($dir, 0775, true);
        file_put_contents($dir . '/studio.html', $html);

        $this->assertStringContainsString('id="stSenarai"', $html);
    }
}
