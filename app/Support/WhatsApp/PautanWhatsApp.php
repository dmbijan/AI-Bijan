<?php

namespace App\Support\WhatsApp;

/**
 * Pautan wa.me (Fasa 1.5a): buka WhatsApp dengan mesej siap ditaip. Tiada API, tiada kos,
 * pengguna sendiri tekan Hantar — jadi tiada mesej keluar tanpa tindakan manusia (pagar owner #3).
 */
class PautanWhatsApp
{
    /** Normalkan nombor Malaysia: "012-345 6789" / "+60 12 3456789" / "0060..." → "60123456789". */
    public static function nombor(?string $telefon): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $telefon);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        }
        if (str_starts_with($d, '0')) {
            $d = '6'.$d;              // 012… → 6012…
        } elseif (str_starts_with($d, '1') && strlen($d) <= 10) {
            $d = '60'.$d;             // 12… → 6012…
        }

        return (strlen($d) >= 10 && strlen($d) <= 15) ? $d : null;
    }

    public static function url(?string $telefon, string $teks): string
    {
        $n = self::nombor($telefon);

        return 'https://wa.me/'.($n ?? '').'?text='.rawurlencode($teks);
    }
}
