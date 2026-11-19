<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/** Papan CRM memanggil tiga laluan statistik ini setiap kali dibuka. */
class CrmStatistikTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected $seed = true;

    public function test_laluan_statistik_crm_tidak_ralat_untuk_syarikat_baharu(): void
    {
        $this->setUpAkses();
        [$u, $t] = $this->daftar('crm@kedai.my', 'Kedai CRM');
        $h = $this->sebagai($u, $t);

        $h->getJson('/api/v1/crm/statistics/leads')->assertOk();
        $h->getJson('/api/v1/crm/statistics/pipeline')
            ->assertOk()
            ->assertJsonPath('total_opportunities', 0);
        $h->getJson('/api/v1/crm/follow-ups')->assertOk();
    }
}
