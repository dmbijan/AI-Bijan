<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;
use Illuminate\Support\Facades\Http;

/**
 * YouTube Data API v3 — resumable upload untuk video.
 * Video mesti boleh dimuat turun oleh pelayan (URL awam).
 */
class YouTubeConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'youtube';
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
            return ['ok' => false, 'ralat' => 'YouTube memerlukan URL video.'];
        }

        $badan = Http::timeout(120)->get($video);
        if ($badan->failed()) {
            return ['ok' => false, 'ralat' => 'YouTube: video tidak dapat dimuat turun (HTTP '.$badan->status().').'];
        }

        $metadata = json_encode([
            'snippet' => [
                'title' => mb_substr((string) ($sasaran->catatan?->title ?: 'Video'), 0, 95),
                'description' => $this->teks($sasaran),
            ],
            'status' => ['privacyStatus' => $akaun->settings['privacy_status'] ?? 'public'],
        ]);

        $mula = $this->http()
            ->withHeaders([
                'Authorization' => 'Bearer '.$akaun->access_token,
                'X-Upload-Content-Type' => 'video/*',
                'X-Upload-Content-Length' => strlen($badan->body()),
            ])
            ->withBody($metadata, 'application/json; charset=UTF-8')
            ->post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status');

        if ($mula->failed()) {
            return $this->gagal($mula, 'YouTube (mula muat naik)');
        }

        $sesi = $mula->header('Location');
        if (! $sesi) {
            return ['ok' => false, 'ralat' => 'YouTube tidak memulangkan URL sesi muat naik.'];
        }

        $muat = Http::timeout(300)
            ->withHeaders(['Authorization' => 'Bearer '.$akaun->access_token, 'Content-Type' => 'video/*'])
            ->withBody($badan->body(), 'video/*')
            ->put($sesi);

        if ($muat->failed() || ! $muat->json('id')) {
            return $this->gagal($muat, 'YouTube (muat naik)');
        }

        $id = (string) $muat->json('id');

        return [
            'ok' => true,
            'external_id' => $id,
            'external_url' => "https://www.youtube.com/watch?v={$id}",
        ];
    }
}
