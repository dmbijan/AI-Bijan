<?php

namespace App\Modules\SocialBridge\Services;

use App\Models\Setting;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/**
 * T-248 Fasa 5: polisi sosial yang DIKAWAL PELANGGAN.
 *
 * AI boleh bertindak sendiri (jana + jadual + siar) TETAPI hanya dalam
 * sempadan polisi ini. Semua nilai lalai konservatif: autonomi mati,
 * kelulusan wajib.
 */
class SocialPolicyService
{
    public const KEY = 'social.policy';

    /** @return array<string, mixed> */
    public function lalai(): array
    {
        return [
            'autonomous' => false,            // AI siar tanpa kelulusan manusia
            'require_approval' => true,
            'platforms' => [],                // kosong = semua platform yang disambung
            'daily_cap' => 5,
            'posting_hours' => ['start' => 9, 'end' => 21],
            'timezone' => 'Asia/Kuala_Lumpur',
            'blocked_topics' => [],
            'tone' => 'friendly',
            'language' => 'ms',
            'emergency_stop' => false,
            'autonomy_level' => 'draft',      // draft|schedule|publish
            'updated_at' => null,
        ];
    }

    /** @return array<string, mixed> */
    public function semasa(): array
    {
        $simpan = Setting::where('key', self::KEY)->value('value');
        $simpan = is_array($simpan) ? $simpan : [];

        return array_merge($this->lalai(), $simpan);
    }

    /** @param array<string, mixed> $data */
    public function simpan(array $data): array
    {
        $sah = $this->sahkan($data);
        $baru = array_merge($this->semasa(), $sah, ['updated_at' => now()->toIso8601String()]);

        Setting::updateOrCreate(['key' => self::KEY], ['value' => $baru]);

        return $baru;
    }

    /** @param array<string, mixed> $data */
    private function sahkan(array $data): array
    {
        $keluar = [];

        if (array_key_exists('autonomous', $data)) {
            $keluar['autonomous'] = (bool) $data['autonomous'];
        }
        if (array_key_exists('require_approval', $data)) {
            $keluar['require_approval'] = (bool) $data['require_approval'];
        }
        if (array_key_exists('emergency_stop', $data)) {
            $keluar['emergency_stop'] = (bool) $data['emergency_stop'];
        }
        if (array_key_exists('platforms', $data)) {
            $sahPlatform = array_keys(config('social_bridge.platforms', []));
            $keluar['platforms'] = array_values(array_intersect((array) $data['platforms'], $sahPlatform));
        }
        if (array_key_exists('daily_cap', $data)) {
            $keluar['daily_cap'] = max(1, min(100, (int) $data['daily_cap']));
        }
        if (array_key_exists('posting_hours', $data)) {
            $k = (array) $data['posting_hours'];
            $mula = max(0, min(23, (int) ($k['start'] ?? 9)));
            $tamat = max($mula + 1, min(24, (int) ($k['end'] ?? 21)));
            $keluar['posting_hours'] = ['start' => $mula, 'end' => $tamat];
        }
        if (array_key_exists('timezone', $data)) {
            $keluar['timezone'] = in_array($data['timezone'], timezone_identifiers_list(), true)
                ? $data['timezone']
                : 'Asia/Kuala_Lumpur';
        }
        if (array_key_exists('blocked_topics', $data)) {
            $keluar['blocked_topics'] = array_values(array_filter(array_map(
                fn ($t) => mb_substr(trim((string) $t), 0, 80),
                (array) $data['blocked_topics']
            )));
        }
        if (array_key_exists('tone', $data)) {
            $keluar['tone'] = mb_substr((string) $data['tone'], 0, 40);
        }
        if (array_key_exists('language', $data)) {
            $keluar['language'] = in_array($data['language'], ['ms', 'en', 'zh', 'ta'], true)
                ? $data['language']
                : 'ms';
        }
        if (array_key_exists('autonomy_level', $data)) {
            $keluar['autonomy_level'] = in_array($data['autonomy_level'], ['draft', 'schedule', 'publish'], true)
                ? $data['autonomy_level']
                : 'draft';
        }

        return $keluar;
    }

    /** Boleh siar sekarang? Pulangkan sebab jika tidak. */
    public function bolehSiarSekarang(): array
    {
        $p = $this->semasa();

        if ($p['emergency_stop']) {
            return ['ok' => false, 'sebab' => 'Emergency stop aktif.'];
        }

        $zon = new \DateTimeZone($p['timezone'] ?: 'Asia/Kuala_Lumpur');
        $jam = (int) now()->setTimezone($zon)->format('G');

        if ($jam < $p['posting_hours']['start'] || $jam >= $p['posting_hours']['end']) {
            return [
                'ok' => false,
                'sebab' => sprintf(
                    'Di luar waktu siaran (%02d:00–%02d:00 %s).',
                    $p['posting_hours']['start'],
                    $p['posting_hours']['end'],
                    $p['timezone']
                ),
            ];
        }

        $hariIni = SocialPostTarget::query()
            ->where('status', SocialPostTarget::STATUS_PUBLISHED)
            ->whereDate('published_at', now()->setTimezone($zon)->toDateString())
            ->count();

        if ($hariIni >= (int) $p['daily_cap']) {
            return ['ok' => false, 'sebab' => "Had siaran harian ({$p['daily_cap']}) telah dicapai."];
        }

        return ['ok' => true, 'sebab' => null];
    }

    /** Semak kandungan terhadap topik terlarang. */
    public function topikDisekat(string $teks): ?string
    {
        $teks = mb_strtolower($teks);
        foreach ($this->semasa()['blocked_topics'] as $t) {
            if ($t !== '' && str_contains($teks, mb_strtolower($t))) {
                return $t;
            }
        }

        return null;
    }
}
