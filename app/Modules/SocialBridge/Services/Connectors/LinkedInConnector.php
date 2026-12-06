<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/** LinkedIn UGC Posts (member atau organization). */
class LinkedInConnector extends BaseConnector
{
    public function platform(): string
    {
        return 'linkedin';
    }

    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $pengarang = $akaun->external_id
            ?: 'urn:li:person:'.($akaun->settings['member_id'] ?? '');

        $res = $this->http()
            ->withHeaders([
                'Authorization' => 'Bearer '.$akaun->access_token,
                'X-Restli-Protocol-Version' => '2.0.0',
            ])
            ->post('https://api.linkedin.com/v2/ugcPosts', [
                'author' => $pengarang,
                'lifecycleState' => 'PUBLISHED',
                'specificContent' => [
                    'com.linkedin.ugc.ShareContent' => [
                        'shareCommentary' => ['text' => $this->teks($sasaran)],
                        'shareMediaCategory' => 'NONE',
                    ],
                ],
                'visibility' => ['com.linkedin.ugc.MemberNetworkVisibility' => 'PUBLIC'],
            ]);

        if ($res->failed()) {
            return $this->gagal($res, 'LinkedIn');
        }

        $id = (string) ($res->header('x-restli-id') ?: $res->json('id') ?: '');

        return [
            'ok' => $id !== '',
            'external_id' => $id,
            'external_url' => $id !== ''
                ? 'https://www.linkedin.com/feed/update/'.rawurlencode($id)
                : null,
            'ralat' => $id === '' ? 'LinkedIn tidak memulangkan id catatan.' : null,
        ];
    }
}
