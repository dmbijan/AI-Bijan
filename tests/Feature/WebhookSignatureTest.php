<?php

namespace Tests\Feature;

use App\Modules\Omnichannel\Models\Channel;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\AksesTenant;
use Tests\TestCase;

/**
 * Tandatangan webhook Omnichannel (WhatsApp/Facebook = X-Hub-Signature-256,
 * Telegram = X-Telegram-Bot-Api-Secret-Token) + cabaran langganan Meta.
 *
 * Dasar "jangan putuskan live": saluran tanpa `webhook_secret` diterima,
 * tetapi `Log::warning('webhook.unverified')` mesti ditulis.
 */
class WebhookSignatureTest extends TestCase
{
    use AksesTenant, RefreshDatabase;

    protected $seed = true;

    private const RAHSIA = 'rahsia-webhook-ujian-4080';

    private function saluran(string $jenis, array $ganti = []): Channel
    {
        $this->setUpAkses();
        [$u, $t] = $this->daftar('webhook@kedai.my', 'Kedai Webhook');
        $this->dalamTenant($t);

        $c = Channel::create(array_merge([
            'name' => 'Saluran Ujian',
            'type' => $jenis,
            'is_active' => true,
            'webhook_secret' => self::RAHSIA,
        ], $ganti));

        app(TenantContext::class)->clear();

        return $c;
    }

    private function hantar(string $laluan, array $badan, array $header = [])
    {
        $raw = json_encode($badan);
        $this->flushHeaders();
        $this->flushSession();
        auth()->forgetGuards();

        return $this->call('POST', $laluan, [], [], [], array_merge([
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], $header), $raw);
    }

    private function sig(string $raw, string $rahsia = self::RAHSIA): array
    {
        return ['HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $raw, $rahsia)];
    }

    #[Test]
    public function whatsapp_tandatangan_sah_diterima(): void
    {
        $this->saluran('whatsapp');
        $badan = ['messages' => []];
        $raw = json_encode($badan);

        $this->hantar('/api/v1/webhooks/whatsapp', $badan, $this->sig($raw))->assertOk();
    }

    #[Test]
    public function whatsapp_badan_diubah_ditolak_401(): void
    {
        $this->saluran('whatsapp');
        $sah = json_encode(['messages' => []]);

        // Tandatangan sah untuk badan LAIN — badan yang dihantar sudah diusik.
        $r = $this->hantar('/api/v1/webhooks/whatsapp', ['messages' => [['from' => '60123']]], $this->sig($sah));

        $r->assertStatus(401);
    }

    #[Test]
    public function whatsapp_tanpa_tandatangan_ditolak_401(): void
    {
        $this->saluran('whatsapp');

        $this->hantar('/api/v1/webhooks/whatsapp', ['messages' => []])->assertStatus(401);
    }

    #[Test]
    public function saluran_tanpa_rahsia_diterima_tetapi_amaran_dilog(): void
    {
        $this->saluran('whatsapp', ['webhook_secret' => null]);
        Log::spy();

        $this->hantar('/api/v1/webhooks/whatsapp', ['messages' => []])->assertOk();

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($mesej, $konteks = []) => $mesej === 'webhook.unverified'
                && ($konteks['type'] ?? null) === 'whatsapp')
            ->once();
    }

    #[Test]
    public function telegram_token_rahsia_sah_diterima_dan_salah_ditolak(): void
    {
        $this->saluran('telegram');

        $this->hantar('/api/v1/webhooks/telegram', ['message' => null], [
            'HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => self::RAHSIA,
        ])->assertOk();

        $this->hantar('/api/v1/webhooks/telegram', ['message' => null], [
            'HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => 'token-salah',
        ])->assertStatus(401);
    }

    #[Test]
    public function facebook_hub_challenge_token_betul_dipulangkan(): void
    {
        $this->saluran('facebook_messenger', ['webhook_secret' => null, 'config' => ['webhook_verify_token' => 'tok-ujian']]);

        $r = $this->get('/api/v1/webhooks/facebook?hub.mode=subscribe&hub.verify_token=tok-ujian&hub.challenge=cabaran-123');

        $r->assertOk()->assertSee('cabaran-123');
    }

    #[Test]
    public function facebook_hub_challenge_token_salah_ditolak(): void
    {
        $this->saluran('facebook_messenger', ['webhook_secret' => null, 'config' => ['webhook_verify_token' => 'tok-ujian']]);

        $this->get('/api/v1/webhooks/facebook?hub.mode=subscribe&hub.verify_token=salah&hub.challenge=cabaran-123')
            ->assertStatus(403);
    }

    #[Test]
    public function facebook_tandatangan_sah_diterima_tamper_ditolak(): void
    {
        $this->saluran('facebook_messenger');
        $badan = ['entry' => []];
        $raw = json_encode($badan);

        $this->hantar('/api/v1/webhooks/facebook', $badan, $this->sig($raw))->assertOk();
        $this->hantar('/api/v1/webhooks/facebook', ['entry' => [['id' => 'x']]], $this->sig($raw))->assertStatus(401);
    }
}
