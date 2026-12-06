<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/** Facebook Page feed — Graph API v21.0. */
class FacebookConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'facebook';
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $versi = config('social_bridge.graph.version', 'v21.0');
        $halaman = $akaun->external_id ?: 'me';
        $medan = ['message' => $this->teks($sasaran), 'access_token' => $akaun->access_token];

        $media = $this->media($sasaran);
        $url = "https://graph.facebook.com/{$versi}/{$halaman}/feed";

        if (count($media) === 1 && ($media[0]['type'] ?? 'image') === 'image') {
            $url = "https://graph.facebook.com/{$versi}/{$halaman}/photos";
            $medan['url'] = $media[0]['url'] ?? '';
        }

        $res = $this->http()->asForm()->post($url, $medan);

        if ($res->failed()) {
            return $this->gagal($res, 'Facebook');
        }

        $id = (string) ($res->json('id') ?? $res->json('post_id') ?? '');

        return [
            'ok' => $id !== '',
            'external_id' => $id,
            'external_url' => $id !== '' ? "https://www.facebook.com/{$id}" : null,
            'ralat' => $id === '' ? 'Facebook tidak memulangkan id catatan.' : null,
        ];
    }
}
