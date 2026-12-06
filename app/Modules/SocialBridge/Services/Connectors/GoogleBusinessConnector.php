<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/** Google Business Profile — localPosts. `external_id` = "accounts/{a}/locations/{l}". */
class GoogleBusinessConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'google_business';
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $lokasi = $akaun->external_id;
        if (! $lokasi) {
            return ['ok' => false, 'ralat' => 'Google Business: laluan lokasi tiada pada akaun.'];
        }

        $res = $this->http()
            ->withHeaders(['Authorization' => 'Bearer '.$akaun->access_token])
            ->post("https://mybusiness.googleapis.com/v4/{$lokasi}/localPosts", [
                'languageCode' => 'ms',
                'summary' => $this->teks($sasaran),
                'topicType' => 'STANDARD',
            ]);

        if ($res->failed()) {
            return $this->gagal($res, 'Google Business');
        }

        $nama = (string) ($res->json('name') ?? '');

        return [
            'ok' => $nama !== '',
            'external_id' => $nama,
            'ralat' => $nama === '' ? 'Google Business tidak memulangkan nama catatan.' : null,
        ];
    }
}
