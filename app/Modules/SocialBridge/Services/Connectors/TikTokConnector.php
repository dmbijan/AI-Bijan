<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/**
 * TikTok Content Posting API — video URL terus (PULL_FROM_URL).
 * TikTok memproses secara async; id publish direkod, status akhir melalui webhook.
 */
class TikTokConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'tiktok';
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $video = null;
        foreach ($this->media($sasaran) as $m) {
            if (($m['type'] ?? '') === 'video') {
                $video = $m['url'] ?? null;
                break;
            }
        }

        if (! $video) {
            return ['ok' => false, 'ralat' => 'TikTok memerlukan video.'];
        }

        $res = $this->http()
            ->withHeaders(['Authorization' => 'Bearer '.$akaun->access_token])
            ->post('https://open.tiktokapis.com/v2/post/publish/video/init/', [
                'post_info' => [
                    'title' => $this->teks($sasaran),
                    'privacy_level' => $akaun->settings['privacy_level'] ?? 'PUBLIC_TO_EVERYONE',
                    'disable_comment' => false,
                ],
                'source_info' => ['source' => 'PULL_FROM_URL', 'video_url' => $video],
            ]);

        if ($res->failed() || ($res->json('error.code') ?? 'ok') !== 'ok') {
            return $this->gagal($res, 'TikTok');
        }

        $id = (string) ($res->json('data.publish_id') ?? '');

        return [
            'ok' => $id !== '',
            'external_id' => $id,
            'ralat' => $id === '' ? 'TikTok tidak memulangkan publish_id.' : null,
        ];
    }
}
