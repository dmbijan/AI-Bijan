<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Modules\AIGateway\Services\CreditPurchaseService;
use App\Modules\AIGateway\Services\ModelCatalogService;
use Illuminate\Http\Request;

/**
 * T-248 §11: laman pemasaran rasmi AI BIJAN (awam, tanpa log masuk).
 *
 * Harga pakej & kredit dibaca dari pangkalan data yang sama seperti
 * aplikasi — tiada angka ditulis tangan di dalam laman.
 */
class LandingController extends Controller
{
    private const BAHASA = ['ms' => 'Bahasa Melayu', 'en' => 'English'];

    public function index(Request $request)
    {
        $lang = $this->bahasa($request);

        $plans = Plan::query()
            ->where('is_active', true)
            ->where('code', '!=', 'percubaan')
            ->where('price_monthly', '>', 0)
            ->orderBy('sort_order')
            ->orderBy('price_monthly')
            ->get()
            ->map(fn (Plan $p) => [
                // Label dua bahasa; nama rasmi plan kekal satu (Super Admin).
                'code' => $p->code,
                'name' => $lang === 'en'
                    ? $p->name
                    : ($p->name_bm ?: $this->labelPlan($p->code) ?? $p->name),
                'description' => $p->description,
                'price_monthly' => number_format((float) $p->price_monthly, 2, '.', ''),
                'price_yearly' => $p->price_yearly !== null
                    ? number_format((float) $p->price_yearly, 2, '.', '')
                    : null,
                'ai_credits_monthly' => (int) $p->ai_credits_monthly,
                'max_users' => (int) $p->max_users,
                'trial_days' => (int) ($p->trial_days ?: config('aibijan.trial_days', 14)),
                'features' => array_slice((array) ($p->features ?? []), 0, 8),
            ])
            ->values()
            ->all();

        $packages = app(CreditPurchaseService::class)->pakejAktif();

        return response()
            ->view('public.landing', [
                'lang' => $lang,
                'bahasa' => self::BAHASA,
                'plans' => $plans,
                'packages' => $packages,
                'models' => $this->modelRingkas(),
                'trialDays' => (int) config('aibijan.trial_days', 14),
            ])
            ->header('Cache-Control', 'public, max-age=300');
    }

    /** Nama plan dalam BM — kod plan tidak diterjemah, labelnya sahaja. */
    private function labelPlan(string $code): ?string
    {
        return match ($code) {
            'starter' => 'Permulaan',
            'growth' => 'Pertumbuhan',
            'enterprise' => 'Perusahaan',
            default => null,
        };
    }

    private function bahasa(Request $request): string
    {
        $lang = strtolower((string) ($request->query('lang') ?? $request->cookie('lang')));

        return array_key_exists($lang, self::BAHASA) ? $lang : 'ms';
    }

    /** Model yang aktif sahaja — tanpa kos pembekal. */
    private function modelRingkas(): array
    {
        // Katalog kosong (DB baharu) tidak boleh menjatuhkan laman awam.
        try {
            return app(ModelCatalogService::class)->listForCustomer();
        } catch (\Throwable) {
            return [];
        }
    }
}
