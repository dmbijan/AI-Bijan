<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/**
 * T-248 Fasa 5: daftar penyambung platform.
 *
 * Jika platform tiada penyambung, `siar()` pulangkan `ok=false` dengan sebab
 * jelas — TIDAK PERNAH menandakan berjaya secara palsu.
 */
class ConnectorRegistry
{
    /** @var array<string, PlatformConnector> */
    protected array $peta;

    public function __construct()
    {
        $semua = [
            new XConnector,
            new FacebookConnector,
            new InstagramConnector,
            new LinkedInConnector,
            new ThreadsConnector,
            new BlueskyConnector,
            new PinterestConnector,
            new TikTokConnector,
            new YouTubeConnector,
            new GoogleBusinessConnector,
        ];

        $this->peta = [];
        foreach ($semua as $c) {
            $this->peta[$c->platform()] = $c;
        }
    }

    public function untuk(string $platform): ?PlatformConnector
    {
        return $this->peta[$platform] ?? null;
    }

    /** Platform yang benar-benar disokong oleh kod hari ini. */
    public function disokong(): array
    {
        return array_keys($this->peta);
    }

    /** @return array{ok: bool, external_id?: string, external_url?: string, ralat?: string} */
    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array
    {
        $c = $this->untuk($sasaran->platform ?: $akaun->platform);

        if ($c === null) {
            return ['ok' => false, 'ralat' => 'Penyambung '.$sasaran->platform.' belum tersedia.'];
        }

        if (empty($akaun->access_token)) {
            return ['ok' => false, 'ralat' => 'Token akses tiada — sambung akaun semula.'];
        }

        try {
            return $c->siar($akaun, $sasaran);
        } catch (\Throwable $e) {
            return ['ok' => false, 'ralat' => 'Penyambung gagal: '.mb_substr($e->getMessage(), 0, 250)];
        }
    }
}
