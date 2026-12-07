<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Modules\AIGateway\Services\CreditPurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * T-248 §11: laman pemasaran awam AI BIJAN.
 * Harga mesti datang dari DB sebenar, bukan angka ditulis tangan.
 */
class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('auth');
        // Suite penuh boleh meninggalkan plan dari seeder ujian lain dalam DB
        // memori yang sama; laman mesti diuji terhadap jadual yang bersih.
        Plan::query()->delete();
    }

    public function test_tetamu_nampak_laman_pemasaran(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('AI Bijan')
            ->assertSee('lp-hero', false)
            ->assertSee('Ruang Kerja AI');
    }

    public function test_harga_pakej_sebenar_dipaparkan_dan_percubaan_disembunyi(): void
    {
        Plan::query()->create([
            'code' => 'percubaan', 'name' => 'Percubaan', 'price_monthly' => 0,
            'is_active' => true, 'modules' => ['*'],
        ]);
        Plan::query()->create([
            'code' => 'starter', 'name' => 'Starter', 'price_monthly' => 88,
            'price_yearly' => 880, 'ai_credits_monthly' => 50000, 'max_users' => 5,
            'is_active' => true, 'modules' => ['*'], 'sort_order' => 1,
        ]);
        Plan::query()->create([
            'code' => 'enterprise', 'name' => 'Enterprise', 'price_monthly' => 1888,
            'is_active' => true, 'modules' => ['*'], 'sort_order' => 2,
        ]);
        // Pakej kredit dari config lalai (sama seperti platform sebenar).
        $lalai = app(CreditPurchaseService::class)->pakejAktif();
        $this->assertNotEmpty($lalai);

        $res = $this->get('/')->assertOk();
        $res->assertViewHas('plans', fn ($plans) => collect($plans)->pluck('code')->all() === ['starter', 'enterprise']);
        $res->assertViewHas('plans', fn ($plans) => collect($plans)->pluck('price_monthly')->all() === ['88.00', '1888.00']);
        $res->assertViewHas('packages', fn ($p) => count($p) === count($lalai) && $p[0]['price'] === $lalai[0]['price']);
        // Harga dipecah markup (RM / 88.00) — semak angka sahaja.
        $res->assertSee('88.00');
    }

    public function test_harga_tak_ditulis_tangan_apabila_db_kosong(): void
    {
        $this->get('/')->assertOk()
            ->assertViewHas('plans', fn ($plans) => $plans === [])
            ->assertDontSee('RM88', false);
    }

    public function test_halaman_perundangan_awam_boleh_dibuka(): void
    {
        $this->get('/privasi')->assertOk()->assertSee('Dasar Privasi');
        $this->get('/terma')->assertOk()->assertSee('Terma Perkhidmatan');
        $this->get('/privasi?lang=en')->assertOk()->assertSee('Privacy Policy');
        $this->get('/terma?lang=en')->assertOk()->assertSee('Terms of Service');
    }

    public function test_tukar_bahasa_english(): void
    {
        $this->get('/?lang=en')->assertOk()
            ->assertSee('Your AI Business Growth Platform')
            ->assertDontSee('Platform Pertumbuhan Perniagaan AI', false);

        $this->get('/?lang=xx')->assertOk()
            ->assertSee('Platform Pertumbuhan Perniagaan AI');
    }
}
