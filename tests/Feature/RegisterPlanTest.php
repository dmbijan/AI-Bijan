<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T-248 §11: CTA harga di laman awam membawa ?plan=code.
 * Daftar mesti memilih plan itu, tetapi hanya jika plan awam & aktif.
 */
class RegisterPlanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Referer', config('app.url'));
        // Beri papan plan yang bersih walau seeder ujian lain sudah menulis ke DB memori.
        Plan::query()->delete();
    }

    private function daftar(string $email, array $tambahan = [])
    {
        return $this->postJson('/api/v1/auth/register', array_merge([
            'name' => 'Pemilik '.$email,
            'email' => $email,
            'password' => 'RahsiaKuat123',
            'company' => 'Syarikat '.$email,
        ], $tambahan));
    }

    public function test_plan_awam_dipilih_semasa_daftar(): void
    {
        Plan::query()->create([
            'code' => 'starter', 'name' => 'Starter', 'price_monthly' => 88,
            'is_active' => true, 'is_public' => true, 'modules' => ['*'],
        ]);

        $this->daftar('pilih@bijan.my', ['plan' => 'starter'])->assertCreated();

        $kod = $this->kodLangganan('pilih@bijan.my');
        $this->assertSame('starter', $kod);
    }

    public function test_plan_tersembunyi_atau_tidak_aktif_diabaikan(): void
    {
        Plan::query()->create([
            'code' => 'sulit', 'name' => 'Sulit', 'price_monthly' => 999,
            'is_active' => true, 'is_public' => false, 'modules' => ['*'],
        ]);
        Plan::query()->create([
            'code' => 'lama', 'name' => 'Lama', 'price_monthly' => 55,
            'is_active' => false, 'is_public' => true, 'modules' => ['*'],
        ]);

        $this->daftar('sulit@bijan.my', ['plan' => 'sulit'])->assertCreated();
        $this->daftar('lama@bijan.my', ['plan' => 'lama'])->assertCreated();

        $this->assertNotSame('sulit', $this->kodLangganan('sulit@bijan.my'));
        $this->assertNotSame('lama', $this->kodLangganan('lama@bijan.my'));
    }

    /** Kod plan langganan aktif syarikat itu (Subscription berskop tenant). */
    private function kodLangganan(string $email): ?string
    {
        $tenant = Tenant::query()->where('name', 'Syarikat '.$email)->firstOrFail();

        return app(TenantContext::class)->runAs(
            $tenant,
            fn () => Plan::query()
                ->whereKey(Subscription::query()->where('tenant_id', $tenant->id)->value('plan_id'))
                ->value('code')
        );
    }

    public function test_plan_tidak_wujud_tidak_menjatuhkan_daftar(): void
    {
        $this->daftar('tiada@bijan.my', ['plan' => 'tak-wujud'])->assertCreated();
        $this->assertNotNull(User::query()->where('email', 'tiada@bijan.my')->first());
    }
}
