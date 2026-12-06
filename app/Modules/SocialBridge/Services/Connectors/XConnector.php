<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/** X (Twitter) API v2 — POST /2/tweets. */
class XConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'x';
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $res = $this->http()
            ->withHeaders(['Authorization' => 'Bearer '.$akaun->access_token])
            ->post('https://api.x.com/2/tweets', ['text' => $this->teks($sasaran)]);

        if ($res->failed()) {
            return $this->gagal($res, 'X');
        }

        $id = (string) ($res->json('data.id') ?? '');

        return [
            'ok' => $id !== '',
            'external_id' => $id,
            'external_url' => $id !== '' ? "https://x.com/i/web/status/{$id}" : null,
            'ralat' => $id === '' ? 'X tidak memulangkan id tweet.' : null,
        ];
    }
}
