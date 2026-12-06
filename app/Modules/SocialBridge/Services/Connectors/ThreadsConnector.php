<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/** Threads (Meta) — container kemudian threads_publish. */
class ThreadsConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'threads';
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $pengguna = $akaun->external_id;
        if (! $pengguna) {
            return ['ok' => false, 'ralat' => 'Threads: external_id (threads user id) tiada.'];
        }

        $asas = "https://graph.threads.net/v1.0/{$pengguna}";
        $media = $this->media($sasaran);

        $medan = ['text' => $this->teks($sasaran), 'access_token' => $akaun->access_token];

        if (($media[0]['type'] ?? 'image') === 'image' && ! empty($media[0]['url'])) {
            $medan['media_type'] = 'IMAGE';
            $medan['image_url'] = $media[0]['url'];
        } else {
            $medan['media_type'] = 'TEXT';
        }

        $cipta = $this->http()->asForm()->post("{$asas}/threads", $medan);
        if ($cipta->failed() || ! $cipta->json('id')) {
            return $this->gagal($cipta, 'Threads (container)');
        }

        $terbit = $this->http()->asForm()->post("{$asas}/threads_publish", [
            'creation_id' => $cipta->json('id'),
            'access_token' => $akaun->access_token,
        ]);

        if ($terbit->failed() || ! $terbit->json('id')) {
            return $this->gagal($terbit, 'Threads (publish)');
        }

        $id = (string) $terbit->json('id');

        return [
            'ok' => true,
            'external_id' => $id,
            'external_url' => "https://www.threads.net/@{$akaun->handle}/post/{$id}",
        ];
    }
}
