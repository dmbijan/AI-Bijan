<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Alat kongsi: HTTP + ekstrak mesej ralat platform + had aksara. */
abstract class BaseConnector implements PlatformConnector
{
    protected function hadAksara(): int
    {
        return (int) config("social_bridge.platforms.{$this->platform()}.max_chars", 2200);
    }

    protected function teks(SocialPostTarget $sasaran): string
    {
        $teks = trim((string) ($sasaran->content ?: $sasaran->catatan?->body));
        $had = $this->hadAksara();

        return mb_strlen($teks) > $had ? mb_substr($teks, 0, $had - 1).'…' : $teks;
    }

    protected function media(SocialPostTarget $sasaran): array
    {
        $media = $sasaran->catatan?->media ?? [];

        return is_array($media) ? array_values(array_filter($media)) : [];
    }

    protected function bearer(SocialAccount $akaun): array
    {
        return ['Authorization' => 'Bearer '.$akaun->access_token];
    }

    protected function http(): PendingRequest
    {
        return Http::timeout((int) config('social_bridge.limits.http_timeout', 30))
            ->retry(1, 300, throw: false);
    }

    /** @return array{ok: bool, external_id?: string, external_url?: string, ralat?: string} */
    protected function gagal(Response $res, string $konteks): array
    {
        $badan = mb_substr($res->body(), 0, 400);
        Log::warning("SocialBridge {$konteks} gagal", ['status' => $res->status(), 'body' => $badan]);

        return [
            'ok' => false,
            'ralat' => "{$konteks}: HTTP {$res->status()} — ".$this->mesejRalat($res),
        ];
    }

    protected function mesejRalat(Response $res): string
    {
        $json = $res->json();

        foreach (['error.message', 'error_description', 'message', 'detail', 'errors.0.message'] as $laluan) {
            $nilai = data_get($json, $laluan);
            if (is_string($nilai) && $nilai !== '') {
                return mb_substr($nilai, 0, 300);
            }
        }

        return mb_substr(trim($res->body()), 0, 300) ?: 'tiada mesej';
    }

    public function metrik(SocialPostTarget $sasaran): array
    {
        return [];
    }
}
