<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/** Pinterest v5 — Pin dengan imej wajib. */
class PinterestConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'pinterest';
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $papan = $akaun->settings['board_id'] ?? $akaun->external_id;
        if (! $papan) {
            return ['ok' => false, 'ralat' => 'Pinterest: board_id tiada dalam tetapan akaun.'];
        }

        $imej = $this->media($sasaran);
        if (($imej[0]['type'] ?? 'image') !== 'image' || empty($imej[0]['url'])) {
            return ['ok' => false, 'ralat' => 'Pinterest memerlukan imej.'];
        }

        $res = $this->http()
            ->withHeaders(['Authorization' => 'Bearer '.$akaun->access_token])
            ->post('https://api.pinterest.com/v5/pins', [
                'board_id' => $papan,
                'title' => mb_substr((string) $sasaran->catatan?->title, 0, 100),
                'description' => $this->teks($sasaran),
                'media_source' => ['source_type' => 'image_url', 'url' => $imej[0]['url']],
            ]);

        if ($res->failed()) {
            return $this->gagal($res, 'Pinterest');
        }

        $id = (string) ($res->json('id') ?? '');

        return [
            'ok' => $id !== '',
            'external_id' => $id,
            'external_url' => $id !== '' ? "https://www.pinterest.com/pin/{$id}/" : null,
            'ralat' => $id === '' ? 'Pinterest tidak memulangkan id pin.' : null,
        ];
    }
}
