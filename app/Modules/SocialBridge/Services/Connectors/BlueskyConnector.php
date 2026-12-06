<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/**
 * Bluesky (AT Protocol). `access_token` disimpan sebagai app password;
 * `handle` ialah identiti. Sesi dicipta setiap siaran — app password tidak luput.
 */
class BlueskyConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'bluesky';
    }

    private function pds(SocialAccount $akaun): string
    {
        return rtrim($akaun->settings['pds_url'] ?? 'https://bsky.social', '/');
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $pds = $this->pds($akaun);

        $sesi = $this->http()->post("{$pds}/xrpc/com.atproto.server.createSession", [
            'identifier' => $akaun->handle ?: $akaun->account_name,
            'password' => $akaun->access_token,
        ]);

        if ($sesi->failed()) {
            return $this->gagal($sesi, 'Bluesky (sesi)');
        }

        $jwt = (string) $sesi->json('accessJwt');
        $did = (string) $sesi->json('did');

        $rekod = [
            '$type' => 'app.bsky.feed.post',
            'text' => $this->teks($sasaran),
            'createdAt' => now()->toIso8601ZuluString(),
        ];

        $res = $this->http()
            ->withHeaders(['Authorization' => 'Bearer '.$jwt, 'Content-Type' => 'application/json'])
            ->post("{$pds}/xrpc/com.atproto.repo.createRecord", [
                'repo' => $did,
                'collection' => 'app.bsky.feed.post',
                'record' => $rekod,
            ]);

        if ($res->failed()) {
            return $this->gagal($res, 'Bluesky (siar)');
        }

        $uri = (string) ($res->json('uri') ?? '');
        $rkey = $uri !== '' ? basename(str_replace(':', '/', $uri)) : '';

        return [
            'ok' => $uri !== '',
            'external_id' => $uri,
            'external_url' => $rkey !== ''
                ? 'https://bsky.app/profile/'.($akaun->handle ?: $did).'/post/'.$rkey
                : null,
            'ralat' => $uri === '' ? 'Bluesky tidak memulangkan URI rekod.' : null,
        ];
    }
}
