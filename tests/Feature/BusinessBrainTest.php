<?php

namespace Tests\Feature;

use App\Modules\AIAgents\Services\AgentMemoryManager;
use App\Modules\AIGateway\Models\AiModel;
use App\Modules\AIGateway\Services\BrainContextService;
use App\Modules\AIGateway\Services\GatewayService;
use App\Modules\PersonalAssistant\Models\MemoryItem;
use App\Modules\PersonalAssistant\Services\VectorStoreService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * T-251: Business Brain mesti benar-benar sampai ke panggilan AI.
 *
 * Sebelum ini gateway tidak pernah membaca profil/memori/dokumen, jadi
 * dakwaan "Business Brain" pada laman pemasaran tidak dipadankan oleh kod.
 */
class BusinessBrainTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected int $tenantId;
    protected int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpAkses();

        [$user, $tenant] = $this->daftar('brain@ujian.test', 'Syarikat Brain');
        $this->userId = $user->id;
        $this->tenantId = $tenant->id;
        $this->dalamTenant($tenant);

        config(['ai_gateway.features.live_calls_enabled' => false]);
    }

    private function profil(array $ubah = []): void
    {
        app(AgentMemoryManager::class)->saveBusinessProfile($this->tenantId, array_merge([
            'business_name' => 'Kedai Bunga Melati',
            'industry_code' => 'florist',
            'business_model' => 'retail',
            'products' => ['Ros merah', 'Bunga kahwin'],
            'custom_instructions' => 'Sebut harga dalam RM sahaja.',
            'language_pref' => 'ms',
            'tone_pref' => 'mesra',
        ], $ubah));
    }

    public function test_brain_kosong_tanpa_profil(): void
    {
        $hasil = app(BrainContextService::class)->build($this->tenantId, $this->userId, 'Harga ros?');

        $this->assertSame('', $hasil['block']);
        $this->assertSame([], $hasil['sources']);
    }

    public function test_brain_mengandungi_profil_perniagaan(): void
    {
        $this->profil();

        $hasil = app(BrainContextService::class)->build($this->tenantId, $this->userId, 'Harga ros?');

        $this->assertStringContainsString('Kedai Bunga Melati', $hasil['block']);
        $this->assertStringContainsString('florist', $hasil['block']);
        $this->assertStringContainsString('Ros merah', $hasil['block']);
        $this->assertStringContainsString('Sebut harga dalam RM sahaja.', $hasil['block']);
        $this->assertContains('profile', array_column($hasil['sources'], 'type'));
    }

    public function test_brain_mengandungi_memori_disahkan(): void
    {
        MemoryItem::create([
            'user_id' => $this->userId,
            'memory_type' => MemoryItem::TYPE_CONTEXT,
            'category' => 'operasi',
            'content_text' => 'Kedai tutup setiap Isnin.',
            'is_verified' => true,
            'confidence_score' => 1.0,
            'source' => 'owner',
        ]);

        $hasil = app(BrainContextService::class)->build($this->tenantId, $this->userId, 'Bila buka?');

        $this->assertStringContainsString('Kedai tutup setiap Isnin.', $hasil['block']);
        $this->assertContains('memory', array_column($hasil['sources'], 'type'));
    }

    public function test_brain_mengandungi_petikan_pengetahuan(): void
    {
        app(VectorStoreService::class)->simpan(
            'Polisi pemulangan',
            'Bunga ros merah boleh dipulangkan dalam 24 jam jika layu.',
            'policy'
        );

        $hasil = app(BrainContextService::class)->build($this->tenantId, $this->userId, 'ros merah layu pulangan');

        $this->assertStringContainsString('Polisi pemulangan', $hasil['block']);
        $this->assertContains('knowledge', array_column($hasil['sources'], 'type'));
    }

    public function test_brain_tidak_membaca_tenant_lain(): void
    {
        app(AgentMemoryManager::class)->saveBusinessProfile($this->tenantId, [
            'business_name' => 'Syarikat A',
        ]);

        [, $lain] = $this->daftar('lain@ujian.test', 'Syarikat Lain');
        app(AgentMemoryManager::class)->saveBusinessProfile($lain->id, [
            'business_name' => 'Rahsia Syarikat B',
        ]);

        $hasil = app(BrainContextService::class)->build($this->tenantId, null, 'profil');

        $this->assertStringContainsString('Syarikat A', $hasil['block']);
        $this->assertStringNotContainsString('Rahsia Syarikat B', $hasil['block']);
    }

    public function test_brain_dihantar_ke_gateway(): void
    {
        $this->profil();

        AiModel::firstOrCreate(
            ['provider_slug' => 'serveras', 'provider_model_id' => 'asai/brain-ujian'],
            [
                'display_name' => 'Model Brain',
                'tier' => 'flash',
                'capabilities' => ['text'],
                'max_context' => 128000,
                'is_active' => true,
                'availability_status' => 'available',
            ]
        );

        // Mod simulasi mengembalikan blok yang dihantar — kita uji penyambungan.
        $hasil = app(GatewayService::class)->call($this->tenantId, [
            ['role' => 'system', 'content' => 'Anda pembantu kedai bunga.'],
            ['role' => 'user', 'content' => 'Cadang bouquet untuk ibu.'],
        ], 'default', ['user_id' => $this->userId, 'model' => 'asai/brain-ujian']);

        $this->assertTrue($hasil['success']);
        $this->assertTrue($hasil['brain']['used']);
        $this->assertSame('profile', $hasil['brain']['sources'][0]['type']);
        $this->assertGreaterThan(0, $hasil['brain']['tokens']);
    }

    public function test_brain_boleh_dimatikan(): void
    {
        $this->profil();

        $hasil = app(GatewayService::class)->call($this->tenantId, [
            ['role' => 'user', 'content' => 'Hai'],
        ], 'default', ['user_id' => $this->userId, 'use_brain' => false]);

        $this->assertFalse($hasil['brain']['used']);
    }

    public function test_pratonton_api_dan_simpan_profil(): void
    {
        $this->sebagai(
            \App\Models\User::find($this->userId),
            \App\Models\Tenant::find($this->tenantId)
        )->putJson('/api/v1/ai-gateway/brain/profile', [
            'business_name' => 'Kedai Kek Manis',
            'industry_code' => 'bakery',
            'products' => ['Kek coklat'],
        ])->assertOk()->assertJson(['success' => true]);

        $this->getJson('/api/v1/ai-gateway/brain')->assertOk()
            ->assertJsonPath('data.has_context', true)
            ->assertJsonPath('data.sources.0.type', 'profile');

        $this->assertStringContainsString(
            'Kedai Kek Manis',
            (string) $this->getJson('/api/v1/ai-gateway/brain')->json('data.block')
        );
    }
}
