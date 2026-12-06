<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * T-243: a signed one-time ticket that carries a signed-in person from AI Bijan
 * to B-POS without a second password. B-POS stays its own app — this only moves
 * the person, never the data.
 *
 * Ticket: base64url(json) . "." . base64url(hmac_sha256(json, secret))
 * Payload: iss, aud, sub (lower email), iat (unix), jti (32 hex), next (local path).
 * Rules: constant-time compare, audience must be bpos, iat within 120 s,
 * jti single-use (5 min in cache), next must be a local path.
 */
class BposSso
{
    public const ISS = 'aibijan';
    public const AUD = 'bpos';
    public const TTL_SECONDS = 120;
    public const REPLAY_WINDOW_SECONDS = 300;

    private function secret(): string
    {
        return (string) config('bpos.sso_secret', '');
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('bpos.url', ''), '/');
    }

    public function enabled(): bool
    {
        return $this->secret() !== '' && $this->baseUrl() !== '';
    }

    /** Build the B-POS entry URL for a person; null when SSO is not configured. */
    public function pautanMasuk(User $user, string $next = ''): ?string
    {
        if (! $this->enabled() || ! $user->is_active || $user->must_set_password) {
            return null;
        }

        $ticket = $this->tanda([
            'iss' => self::ISS,
            'aud' => self::AUD,
            'sub' => strtolower($user->email),
            'iat' => now()->timestamp,
            'jti' => bin2hex(random_bytes(16)),
        ] + ($next !== '' ? ['next' => $this->selamatLaluan($next)] : []));

        return $this->baseUrl().'/sso/aibijan?token='.urlencode($ticket);
    }

    /**
     * Verify a ticket that B-POS sent back to us. Returns the viewer's email and
     * the requested path, or null when anything is off. A replayed ticket fails.
     */
    public function sahkan(string $ticket): ?array
    {
        if (! $this->enabled() || $this->secret() === '') {
            return null;
        }

        $bahagian = explode('.', $ticket);
        if (count($bahagian) !== 2) {
            return null;
        }

        [$payloadB64, $sigB64] = $bahagian;
        $payload = $this->buka($payloadB64);
        $sig = $this->buka($sigB64);
        if ($payload === null || $sig === null) {
            return null;
        }

        $dijangka = hash_hmac('sha256', $payloadB64, $this->secret(), true);
        if (! hash_equals($dijangka, $sig)) {
            Log::warning('bpos.sso.bad_signature');

            return null;
        }

        $data = json_decode($payload, true);
        if (! is_array($data)) {
            return null;
        }

        $iss = (string) ($data['iss'] ?? '');
        $aud = (string) ($data['aud'] ?? '');
        $sub = strtolower((string) ($data['sub'] ?? ''));
        $iat = (int) ($data['iat'] ?? 0);
        $jti = (string) ($data['jti'] ?? '');

        if ($iss !== self::AUD || $aud !== self::ISS || $sub === '' || ! filter_var($sub, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        if ($jti === '' || strlen($jti) !== 32 || ! ctype_xdigit($jti)) {
            return null;
        }
        if (abs(now()->timestamp - $iat) > self::TTL_SECONDS) {
            return null;
        }
        if (! Cache::add('bpos:sso:jti:'.$jti, 1, self::REPLAY_WINDOW_SECONDS)) {
            return null; // already used
        }

        return [
            'email' => $sub,
            'next' => $this->selamatLaluan((string) ($data['next'] ?? '')),
        ];
    }

    private function tanda(array $data): string
    {
        $payload = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $b64 = $this->tutup($payload);
        $sig = hash_hmac('sha256', $b64, $this->secret(), true);

        return $b64.'.'.$this->tutup($sig);
    }

    /** Accept only paths on this site: starts with "/" but "//host" is a redirect trick. */
    public function selamatLaluan(string $path): string
    {
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, "\n") || str_contains($path, "\r")) {
            return '';
        }

        return $path;
    }

    private function tutup(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private function buka(string $b64): ?string
    {
        $raw = base64_decode(strtr($b64, '-_', '+/'), true);

        return $raw === false ? null : $raw;
    }
}
