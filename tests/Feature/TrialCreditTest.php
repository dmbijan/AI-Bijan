<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Tenant;
use App\Modules\AIGateway\Models\AiCreditWallet;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T-243: akaun percubaan baharu mesti boleh guna AI.
 *
 * Plan `percubaan` memberi 0 kredit bulanan; tanpa kredit percubaan, setiap
 * pendaftaran baharu terus tersekat pada "Baki kredit AI tidak mencukupi".
 */
class TrialCreditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Referer', config('app.url'));
        Plan::query()->delete();
        config(['aibijan.trial_credits' => 500]);
    }

    private function daftar(string $email)
    {
        return $this->postJson('/api/v1/auth/register', [
            'name' => 'Pemilik '.$email,
            'email' => $email,
            'password' => 'RahsiaKuat123',
            'company' => 'Syarikat '.$email,
        ])->assertCreated();
    }

    public function test_tenant_percubaan_dapat_kredit_dan_boleh_jana(): void
    {
        $this->daftar('percubaan@bijan.my');

        $tenant = Tenant::query()->where('name', 'Syarikat percubaan@bijan.my')->firstOrFail();

        $baki = app(TenantContext::class)->runAs(
            $tenant,
            fn () => AiCreditWallet::forTenant($tenant->id)->effectiveBalance()
        );

        $this->assertSame(500.0, (float) $baki);

        $ledger = DB::table('ai_wallet_ledger')
            ->where('tenant_id', $tenant->id)
            ->where('reference', 'TRIAL-GRANT')
            ->first();

        $this->assertNotNull($ledger, 'Kredit percubaan mesti direkod dalam ledger.');
        $this->assertSame('top_up', $ledger->type);
    }

    public function test_kredit_percubaan_boleh_dimatikan(): void
    {
        config(['aibijan.trial_credits' => 0]);

        $this->daftar('tiada-kredit@bijan.my');
        $tenant = Tenant::query()->where('name', 'Syarikat tiada-kredit@bijan.my')->firstOrFail();

        $baki = app(TenantContext::class)->runAs(
            $tenant,
            fn () => AiCreditWallet::forTenant($tenant->id)->effectiveBalance()
        );

        $this->assertSame(0.0, (float) $baki);
        $this->assertFalse(DB::table('ai_wallet_ledger')
            ->where('tenant_id', $tenant->id)
            ->where('reference', 'TRIAL-GRANT')
            ->exists());
    }
}
