<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * T-248 §11: halaman perundangan awam (privasi, terma).
 *
 * Teks ringkas dan tepat tentang apa yang sistem ini sebenarnya simpan dan
 * buat. Tiada janji pematuhan yang tidak disahkan peguam — pemilik perlu
 * semak teks ini sebelum ia dianggap dokumen rasmi syarikat.
 */
class LegalController extends Controller
{
    public function privasi(Request $request)
    {
        return $this->papar($request, 'privasi');
    }

    public function terma(Request $request)
    {
        return $this->papar($request, 'terma');
    }

    private function papar(Request $request, string $jenis)
    {
        $lang = in_array($request->query('lang'), ['ms', 'en'], true)
            ? (string) $request->query('lang')
            : 'ms';

        return response()
            ->view('public.legal', [
                'jenis' => $jenis,
                'lang' => $lang,
                'dikemaskini' => '2026-12-07',
            ])
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
