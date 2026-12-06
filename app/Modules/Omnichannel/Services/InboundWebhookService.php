<?php

namespace App\Modules\Omnichannel\Services;

use App\Modules\Omnichannel\Models\Channel;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InboundWebhookService
{
    /** Jenis saluran dalam `omnichannel_channels.type` bagi setiap vendor webhook. */
    private const JENIS_SALURAN = [
        'whatsapp' => ['whatsapp'],
        'facebook' => ['facebook', 'facebook_messenger'],
        'telegram' => ['telegram'],
    ];

    /**
     * Handle incoming webhook from WhatsApp
     */
    public function handleWhatsApp(Request $request)
    {
        try {
            $payload = $request->all();

            // Verify webhook signature
            if (!$this->verifyWebhookSignature($request, 'whatsapp')) {
                return response()->json(['error' => 'Invalid signature'], 401);
            }

            // Process each message in the webhook
            foreach ($payload['messages'] ?? [] as $messageData) {
                $this->processWhatsAppMessage($messageData);
            }

            return response()->json(['status' => 'ok']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Handle incoming webhook from Facebook Messenger
     */
    public function handleFacebook(Request $request)
    {
        try {
            // GET `hub.*` = cabaran langganan Meta. Token MESTI disahkan dahulu;
            // sebelum ini cabaran dipulangkan tanpa semakan langsung.
            if ($request->isMethod('GET') || $request->query->has('hub.challenge') || $request->query->has('hub_challenge')) {
                return $this->jawabCabaranLangganan($request, 'facebook');
            }

            if (! $this->verifyWebhookSignature($request, 'facebook')) {
                return response()->json(['error' => 'Invalid signature'], 401);
            }

            $payload = $request->all();

            foreach ($payload['entry'] ?? [] as $entry) {
                foreach ($entry['messaging'] ?? [] as $messageData) {
                    $this->processFacebookMessage($messageData);
                }
            }

            return response()->json(['status' => 'ok']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Handle incoming webhook from Telegram
     */
    public function handleTelegram(Request $request)
    {
        try {
            if (! $this->verifyWebhookSignature($request, 'telegram')) {
                return response()->json(['error' => 'Invalid signature'], 401);
            }

            $update = $request->all();

            if (isset($update['message'])) {
                $this->processTelegramMessage($update['message']);
            }

            return response()->json(['status' => 'ok']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Process WhatsApp message
     */
    protected function processWhatsAppMessage($messageData)
    {
        $channel = \App\Modules\Omnichannel\Models\Channel::where('type', 'whatsapp')
            ->active()
            ->first();

        if (!$channel) {
            return;
        }

        $contactIdentifier = $messageData['from'] ?? '';
        
        $messagePayload = [
            'tenant_id' => app(TenantContext::class)->id() ?? $this->getTenantFromChannel($channel),
            'channel_id' => $channel->id,
            'sender_id' => $contactIdentifier,
            'sender_name' => $messageData['sender_name'] ?? null,
            'phone' => $contactIdentifier,
            'message_type' => $messageData['type'] ?? 'text',
            'content' => $this->extractContent($messageData),
            'metadata' => ['source' => 'whatsapp', 'raw' => $messageData],
        ];

        app(MessageService::class)->handleInbound($messagePayload);
    }

    /**
     * Process Facebook message
     */
    protected function processFacebookMessage($messageData)
    {
        $channel = \App\Modules\Omnichannel\Models\Channel::where('type', 'facebook_messenger')
            ->active()
            ->first();

        if (!$channel) {
            return;
        }

        $senderId = $messageData['sender']['id'] ?? '';
        
        $messagePayload = [
            'tenant_id' => app(TenantContext::class)->id() ?? $this->getTenantFromChannel($channel),
            'channel_id' => $channel->id,
            'sender_id' => $senderId,
            'sender_name' => $messageData['sender']['name'] ?? null,
            'social_handle' => $senderId,
            'message_type' => $messageData['message']['text'] ? 'text' : 'attachment',
            'content' => ['text' => $messageData['message']['text'] ?? ''],
            'metadata' => ['source' => 'facebook', 'raw' => $messageData],
        ];

        app(MessageService::class)->handleInbound($messagePayload);
    }

    /**
     * Process Telegram message
     */
    protected function processTelegramMessage($message)
    {
        $channel = \App\Modules\Omnichannel\Models\Channel::where('type', 'telegram')
            ->active()
            ->first();

        if (!$channel) {
            return;
        }

        $senderId = $message['from']['id'] ?? '';
        
        $messagePayload = [
            'tenant_id' => app(TenantContext::class)->id() ?? $this->getTenantFromChannel($channel),
            'channel_id' => $channel->id,
            'sender_id' => $senderId,
            'sender_name' => ($message['from']['first_name'] ?? '') . ' ' . ($message['from']['last_name'] ?? ''),
            'social_handle' => '@' . ($message['from']['username'] ?? $senderId),
            'message_type' => $message['text'] ? 'text' : 'media',
            'content' => ['text' => $message['text'] ?? ''],
            'metadata' => ['source' => 'telegram', 'raw' => $message],
        ];

        app(MessageService::class)->handleInbound($messagePayload);
    }

    /**
     * Extract content based on message type
     */
    protected function extractContent($messageData)
    {
        $type = $messageData['type'] ?? 'text';
        
        switch ($type) {
            case 'text':
                return ['text' => $messageData['text'] ?? ''];
            case 'image':
                return [
                    'text' => $messageData['caption'] ?? '',
                    'media_url' => $messageData['media_url'] ?? null,
                ];
            case 'location':
                return [
                    'latitude' => $messageData['latitude'],
                    'longitude' => $messageData['longitude'],
                    'name' => $messageData['name'] ?? null,
                ];
            default:
                return ['text' => '[Media not supported]'];
        }
    }

    /**
     * Sahkan tandatangan badan permintaan webhook.
     *
     * - WhatsApp / Facebook (Meta): `X-Hub-Signature-256` = 'sha256=' . HMAC-SHA256(badan mentah, rahsia).
     * - Telegram: `X-Telegram-Bot-Api-Secret-Token` mesti sama dengan rahsia saluran.
     *
     * ⚠️ Jika TIADA rahsia dikonfigurasikan untuk saluran (baris saluran tiada,
     * atau `webhook_secret` kosong), fungsi ini MEMULANGKAN `true` dan menulis
     * `Log::warning('webhook.unverified', ...)` supaya aplikasi langsung tidak
     * terputus semasa pemilik belum siapkan kredensial — tetapi jurang itu
     * kekal kelihatan dalam log. Failkan rahsia melalui panel Omnichannel.
     *
     * @param  string  $jenis  whatsapp|facebook|telegram
     */
    protected function verifyWebhookSignature(Request $request, string $jenis = 'whatsapp')
    {
        $saluran = $this->cariSaluran($jenis);
        $berahsia = $saluran->filter(fn ($s) => filled($s->webhook_secret));

        if ($berahsia->isEmpty()) {
            Log::warning('webhook.unverified', [
                'type' => $jenis,
                'channel_id' => $saluran->first()?->id,
                'path' => $request->path(),
                'reason' => $saluran->isEmpty() ? 'no channel configured' : 'webhook_secret empty',
            ]);

            return true;
        }

        // Satu endpoint dikongsi semua tenant — terima jika tandatangan cocok
        // dengan MANA-MANA rahsia saluran jenis ini.
        if ($jenis === 'telegram') {
            $diterima = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

            return $diterima !== '' && $berahsia->contains(fn ($s) => hash_equals((string) $s->webhook_secret, $diterima));
        }

        // Meta: tandatangan dihantar sebagai 'sha256=<hex>' atas BADAN MENTAH.
        $diterima = (string) $request->header('X-Hub-Signature-256', '');
        if ($diterima === '') {
            return false;
        }

        $mentah = $request->getContent();

        return $berahsia->contains(
            fn ($s) => hash_equals('sha256='.hash_hmac('sha256', $mentah, (string) $s->webhook_secret), $diterima)
        );
    }

    /**
     * Cabaran langganan Meta (`GET ?hub.mode=subscribe&hub.verify_token=…&hub.challenge=…`).
     * Token disemak terhadap `config.webhook_verify_token`/`verify_token` saluran,
     * atau `webhook_secret`. Tanpa token dikonfigurasikan: dibenarkan + amaran log
     * (sama dasar dengan `verifyWebhookSignature`).
     */
    protected function jawabCabaranLangganan(Request $request, string $jenis)
    {
        $cabaran = $request->query('hub.challenge', $request->query('hub_challenge'));
        $token = $request->query('hub.verify_token', $request->query('hub_verify_token'));

        $saluran = $this->cariSaluran($jenis);
        $jangkaan = $saluran
            ->map(fn ($s) => ($s->config['webhook_verify_token'] ?? $s->config['verify_token'] ?? null) ?: $s->webhook_secret)
            ->filter(fn ($v) => filled($v))
            ->map(fn ($v) => (string) $v);

        if ($jangkaan->isEmpty()) {
            Log::warning('webhook.unverified', [
                'type' => $jenis,
                'channel_id' => $saluran->first()?->id,
                'path' => $request->path(),
                'reason' => 'verify token not configured',
            ]);

            return response((string) $cabaran);
        }

        if (! is_string($token) || $token === '' || ! $jangkaan->contains(fn ($v) => hash_equals($v, $token))) {
            return response()->json(['error' => 'Invalid verify token'], 403);
        }

        return response((string) $cabaran);
    }

    /**
     * Semua saluran bagi jenis webhook — LINTAS tenant (webhook tiada
     * TenantContext), jadi skop global `tenant` mesti dilangkau.
     *
     * @return \Illuminate\Support\Collection<int, Channel>
     */
    protected function cariSaluran(string $jenis)
    {
        $jenis = self::JENIS_SALURAN[$jenis] ?? [$jenis];

        return Channel::withoutGlobalScope('tenant')
            ->whereIn('type', $jenis)
            ->orderBy('is_active', 'desc')
            ->orderBy('id')
            ->get();
    }

    /**
     * Get tenant from channel
     */
    protected function getTenantFromChannel($channel)
    {
        return $channel->tenant_id;
    }
}
