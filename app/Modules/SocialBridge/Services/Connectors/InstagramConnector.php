<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/** Instagram Graph — media container kemudian publish (berbilang imej = carousel). */
class InstagramConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'instagram';
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $versi = config('social_bridge.graph.version', 'v21.0');
        $pengguna = $akaun->external_id;
        if (! $pengguna) {
            return ['ok' => false, 'ralat' => 'Instagram: external_id (IG user id) tiada pada akaun.'];
        }

        $media = $this->media($sasaran);
        $imej = array_values(array_filter($media, fn ($m) => ($m['type'] ?? 'image') === 'image'));

        if ($imej === []) {
            return ['ok' => false, 'ralat' => 'Instagram memerlukan sekurang-kurangnya satu imej.'];
        }

        $asas = "https://graph.facebook.com/{$versi}/{$pengguna}";

        if (count($imej) === 1) {
            $cipta = $this->http()->asForm()->post("{$asas}/media", [
                'image_url' => $imej[0]['url'],
                'caption' => $this->teks($sasaran),
                'access_token' => $akaun->access_token,
            ]);
        } else {
            // Carousel: container anak dahulu, kemudian container induk.
            $anak = [];
            foreach (array_slice($imej, 0, 10) as $m) {
                $r = $this->http()->asForm()->post("{$asas}/media", [
                    'image_url' => $m['url'],
                    'is_carousel_item' => 'true',
                    'access_token' => $akaun->access_token,
                ]);
                if ($r->failed() || ! $r->json('id')) {
                    return $this->gagal($r, 'Instagram (item carousel)');
                }
                $anak[] = $r->json('id');
            }
            $cipta = $this->http()->asForm()->post("{$asas}/media", [
                'media_type' => 'CAROUSEL',
                'children' => implode(',', $anak),
                'caption' => $this->teks($sasaran),
                'access_token' => $akaun->access_token,
            ]);
        }

        if ($cipta->failed() || ! $cipta->json('id')) {
            return $this->gagal($cipta, 'Instagram (container)');
        }

        $terbit = $this->http()->asForm()->post("{$asas}/media_publish", [
            'creation_id' => $cipta->json('id'),
            'access_token' => $akaun->access_token,
        ]);

        if ($terbit->failed() || ! $terbit->json('id')) {
            return $this->gagal($terbit, 'Instagram (publish)');
        }

        return [
            'ok' => true,
            'external_id' => (string) $terbit->json('id'),
            'external_url' => 'https://www.instagram.com/p/'.$terbit->json('id'),
        ];
    }
}
