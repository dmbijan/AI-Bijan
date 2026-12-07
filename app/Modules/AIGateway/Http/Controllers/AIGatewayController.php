<?php

namespace App\Modules\AIGateway\Http\Controllers;

use App\Support\Tenancy\TenantContext;

use App\Http\Controllers\Controller;
use App\Modules\AIGateway\Services\GatewayService;
use App\Modules\AIGateway\Services\ModelCatalogService;
use App\Modules\AIGateway\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AIGatewayController extends Controller
{
    public function __construct(
        protected GatewayService $gateway,
        protected WalletService $wallet,
        protected ModelCatalogService $catalog
    ) {
    }

    private function tenantId(): int
    {
        return app(\App\Support\Tenancy\TenantContext::class)->id();
    }

    // ===== Model Catalog (customer view) =====

    public function listModels(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->catalog->listForCustomer($request->input('tier')),
            'tiers' => config('ai_gateway.tiers'),
        ]);
    }

    // ===== Chat / Completion =====

    public function chat(Request $request): JsonResponse
    {
        $request->validate([
            'messages' => 'required|array|min:1',
            'messages.*.role' => 'required|in:system,user,assistant',
            'messages.*.content' => 'required|string',
            'task_type' => 'nullable|string',
            'model' => 'nullable|string',
            'temperature' => 'nullable|numeric|min:0|max:2',
            'max_output_tokens' => 'nullable|integer|min:1',
        ]);

        $result = $this->gateway->call(
            $this->tenantId(),
            $request->messages,
            $request->input('task_type', 'default'),
            [
                'user_id' => auth()->id(),
                'agent_key' => $request->input('agent_key'),
                'source_module' => $request->input('source_module', 'ai_gateway'),
                'model' => $request->input('model'),
                'temperature' => $request->input('temperature'),
                'max_output_tokens' => $request->input('max_output_tokens'),
            ]
        );

        $status = ($result['success'] ?? false) ? 200 : 422;

        return response()->json($result, $status);
    }

    // ===== Wallet =====

    public function getWallet(): JsonResponse
    {
        $wallet = $this->wallet->get($this->tenantId());

        return response()->json([
            'success' => true,
            'data' => [
                'balance' => (float) $wallet->balance,
                'period_quota' => (float) $wallet->period_quota,
                'used_this_period' => (float) $wallet->used_this_period,
                'effective_balance' => $wallet->effectiveBalance(),
                'usage_percent' => $wallet->usagePercent(),
                'period_start' => $wallet->period_start,
                'period_end' => $wallet->period_end,
                'currency' => $wallet->currency,
                'auto_recharge_enabled' => $wallet->auto_recharge_enabled,
            ],
            'alerts' => $wallet->applicableAlerts(),
        ]);
    }

    public function walletLedger(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->wallet->ledger($this->tenantId(), $request->integer('limit', 50)),
        ]);
    }

    public function usageSummary(Request $request): JsonResponse
    {
        $from = $request->filled('from') ? \Carbon\Carbon::parse($request->from) : null;
        $to = $request->filled('to') ? \Carbon\Carbon::parse($request->to) : null;

        return response()->json([
            'success' => true,
            'data' => $this->wallet->usageSummary($this->tenantId(), $from, $to),
        ]);
    }

    /**
     * GET /api/v1/ai-gateway/brain — apa yang AI tahu tentang perniagaan ini.
     *
     * Pelanggan boleh lihat blok konteks sebenar yang dihantar ke model
     * (tanpa kos pembekal dan tanpa data tenant lain).
     */
    public function brainPreview(Request $request): JsonResponse
    {
        $query = (string) $request->input('query', '');

        $hasil = app(\App\Modules\AIGateway\Services\BrainContextService::class)
            ->build($this->tenantId(), auth()->id(), $query);

        return response()->json([
            'success' => true,
            'data' => [
                'has_context' => $hasil['block'] !== '',
                'chars' => $hasil['chars'],
                'tokens' => $hasil['tokens'],
                'sources' => $hasil['sources'],
                'block' => $hasil['block'],
            ],
        ]);
    }

    /**
     * PUT /api/v1/ai-gateway/brain/profile — simpan profil perniagaan.
     *
     * Disimpan melalui AgentMemoryManager supaya format kekal satu sumber.
     */
    public function saveBrainProfile(Request $request): JsonResponse
    {
        $d = $request->validate([
            'business_name' => 'nullable|string|max:200',
            'industry_code' => 'nullable|string|max:80',
            'business_model' => 'nullable|string|max:80',
            'products' => 'nullable|array|max:50',
            'products.*' => 'nullable|string|max:200',
            'customers_summary' => 'nullable|array|max:20',
            'org_structure' => 'nullable|array|max:50',
            'custom_instructions' => 'nullable|string|max:3000',
            'language_pref' => 'nullable|in:ms,en,zh,ta',
            'tone_pref' => 'nullable|string|max:40',
        ]);

        app(\App\Modules\AIAgents\Services\AgentMemoryManager::class)
            ->saveBusinessProfile($this->tenantId(), $d);

        return response()->json([
            'success' => true,
            'message' => 'Profil perniagaan disimpan. AI akan menggunakannya pada panggilan seterusnya.',
        ]);
    }

    /**
     * T-248: kredit AI hanya ditambah selepas bayaran disahkan (CHIP).
     * Tiada lagi top-up percuma daripada klien.
     */
    public function topUp(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Kredit AI ditambah hanya selepas pembayaran disahkan. Beli pakej kredit melalui Bil.',
        ], 403);
    }

    /** GET /api/v1/ai-gateway/credits/packages — pakej kredit untuk pelanggan. */
    public function creditPackages(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => app(\App\Modules\AIGateway\Services\CreditPurchaseService::class)->pakejAktif(),
            'nota' => '1 kredit = RM0.01. Kredit ditambah hanya selepas bayaran CHIP disahkan.',
        ]);
    }

    /** GET /api/v1/ai-gateway/credits/summary — baki + harga jual (tanpa kos pembekal). */
    public function creditSummary(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => app(\App\Modules\AIGateway\Services\CreditPurchaseService::class)
                ->ringkasan($this->tenantId()),
        ]);
    }

    /** POST /api/v1/ai-gateway/credits/checkout — cipta invois CHIP untuk pakej kredit. */
    public function creditCheckout(Request $request): JsonResponse
    {
        $d = $request->validate([
            'package_code' => 'required|string|max:40',
            'email' => 'required|email',
            'name' => 'nullable|string|max:180',
            'phone' => 'nullable|string|max:30',
        ]);

        try {
            $hasil = app(\App\Modules\AIGateway\Services\CreditPurchaseService::class)->ciptaInvois(
                $this->tenantId(),
                $d['package_code'],
                $d['email'],
                $d['name'] ?? $request->user()?->name,
                $d['phone'] ?? null,
            );
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'charge_id' => $hasil['charge']->id,
                'checkout_url' => $hasil['checkout_url'],
                'amount' => (string) $hasil['charge']->amount,
                'status' => $hasil['charge']->status,
            ],
        ], 201);
    }

    /**
     * T-248: harga & kos pembekal hanya untuk Super Admin platform —
     * pemilik tenant tidak boleh menetapkan pengganda sendiri.
     */
    private function pastikanSuperAdmin(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && $u->is_platform_admin && $u->is_active, 403);
    }

    // ===== Admin — Harga AI (T-248) =====

    public function adminPricing(Request $request): JsonResponse
    {
        $this->pastikanSuperAdmin($request);

        return response()->json([
            'success' => true,
            'data' => \App\Modules\AIGateway\Models\AiPricingSetting::semasa(),
        ]);
    }

    public function adminUpdatePricing(Request $request): JsonResponse
    {
        $this->pastikanSuperAdmin($request);
        $d = $request->validate([
            'default_multiplier' => 'required|numeric|min:1|max:100',
            'minimum_charge' => 'nullable|numeric|min:0|max:1000',
            'round_up_to_sen' => 'nullable|boolean',
        ]);

        $setting = \App\Modules\AIGateway\Models\AiPricingSetting::semasa();
        $setting->fill($d + ['updated_by' => $request->user()?->id])->save();
        app(\App\Services\AuditLogger::class)->log('ai_gateway.pricing_updated', $setting, null, [
            'default_multiplier' => $setting->default_multiplier,
            'minimum_charge' => $setting->minimum_charge,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengganda harga AI dikemas kini.',
            'data' => $setting->fresh(),
        ]);
    }

    /** Kos pembekal & kadar runcit per model — untuk super admin sahaja. */
    public function adminModelRates(Request $request): JsonResponse
    {
        $this->pastikanSuperAdmin($request);
        $rows = \App\Modules\AIGateway\Models\AiModel::query()->orderBy('provider_slug')->orderBy('display_name')->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'provider_slug' => $m->provider_slug,
                'display_name' => $m->display_name,
                'tier' => $m->tier,
                'is_active' => $m->is_active,
                'provider_costs' => $m->providerCosts(),
                'retail_multiplier' => $m->retail_multiplier !== null ? (float) $m->retail_multiplier : null,
                'retail' => $m->retailRates(),
            ]);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * GET /api/v1/ai-gateway/admin/profitability — hasil, kos pembekal, untung.
     *
     * T-248: pelanggan bayar kos × 12; laporan ini tunjuk untung sebenar
     * setiap model. Super Admin sahaja.
     */
    public function adminProfitability(Request $request): JsonResponse
    {
        $this->pastikanSuperAdmin($request);

        $dari = $request->date('from') ?: now()->startOfMonth();
        $hingga = $request->date('to') ?: now();

        $perModel = \App\Modules\AIGateway\Models\AiUsageEvent::withoutGlobalScope('tenant')
            ->whereBetween('created_at', [$dari->copy()->startOfDay(), $hingga->copy()->endOfDay()])
            ->where('status', 'success')
            ->get(['provider_model_id', 'model_display_name', 'credits_charged', 'cost_rm', 'metadata'])
            ->groupBy('provider_model_id')
            ->map(function ($rows, $modelId) {
                $hasil = $kos = 0.0;

                foreach ($rows as $r) {
                    $hasil += (float) $r->cost_rm;
                    $kos += (float) ($r->metadata['provider_cost_rm'] ?? 0);
                }

                return [
                    'model' => $rows->first()->model_display_name,
                    'provider_model_id' => $modelId,
                    'requests' => $rows->count(),
                    'revenue_rm' => round($hasil, 2),
                    'provider_cost_rm' => round($kos, 2),
                    'profit_rm' => round($hasil - $kos, 2),
                    'margin_percent' => $hasil > 0 ? round((($hasil - $kos) / $hasil) * 100, 1) : null,
                ];
            })
            ->sortByDesc('revenue_rm')
            ->values();

        return response()->json([
            'success' => true,
            'period' => ['from' => $dari->toDateString(), 'to' => $hingga->toDateString()],
            'summary' => [
                'revenue_rm' => round((float) $perModel->sum('revenue_rm'), 2),
                'provider_cost_rm' => round((float) $perModel->sum('provider_cost_rm'), 2),
                'profit_rm' => round((float) $perModel->sum('profit_rm'), 2),
                'multiplier' => (float) \App\Modules\AIGateway\Models\AiPricingSetting::semasa()->pengganda(),
            ],
            'by_model' => $perModel,
        ]);
    }

    public function adminUpdateModelCost(Request $request, int $id): JsonResponse
    {
        $this->pastikanSuperAdmin($request);
        $d = $request->validate([
            'provider_cost_input' => 'nullable|numeric|min:0|max:1000',
            'provider_cost_output' => 'nullable|numeric|min:0|max:1000',
            'provider_cost_cached' => 'nullable|numeric|min:0|max:1000',
            'retail_multiplier' => 'nullable|numeric|min:1|max:100',
        ]);

        $model = \App\Modules\AIGateway\Models\AiModel::findOrFail($id);
        $model->fill($d)->save();

        return response()->json([
            'success' => true,
            'message' => 'Kos pembekal & pengganda model dikemas kini.',
            'data' => ['id' => $model->id, 'provider_costs' => $model->providerCosts(), 'retail' => $model->retailRates()],
        ]);
    }

    // ===== Admin — Model Catalog =====

    public function adminListModels(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->catalog->listForAdmin($request->all()),
            'health' => $this->catalog->healthCheck(),
        ]);
    }

    public function adminUpsertModel(Request $request): JsonResponse
    {
        $request->validate([
            'provider_slug' => 'required|string',
            'provider_model_id' => 'required|string',
            'display_name' => 'required|string',
            'tier' => 'required|in:flash,standard,premium,ultra',
        ]);

        try {
            $model = $this->catalog->upsert($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Model disimpan dalam katalog.',
                'data' => $model,
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function adminToggleModel(int $id): JsonResponse
    {
        try {
            $model = $this->catalog->toggle($id);
            return response()->json([
                'success' => true,
                'message' => $model->is_active ? 'Model diaktifkan.' : 'Model dinyahaktifkan.',
                'data' => $model,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    public function adminUsageByModel(Request $request): JsonResponse
    {
        $from = $request->filled('from') ? \Carbon\Carbon::parse($request->from) : null;
        $to = $request->filled('to') ? \Carbon\Carbon::parse($request->to) : null;

        return response()->json([
            'success' => true,
            'data' => $this->catalog->usageByModel($this->tenantId(), $from, $to),
        ]);
    }

    // ===== Admin — Usage Events =====

    public function adminUsageEvents(Request $request): JsonResponse
    {
        $query = \App\Modules\AIGateway\Models\AiUsageEvent::forTenant($this->tenantId());

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('model')) {
            $query->byModel($request->model);
        }
        if ($request->filled('agent_key')) {
            $query->byAgent($request->agent_key);
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderByDesc('created_at')->paginate($request->integer('per_page', 50)),
        ]);
    }

    // ===== Metadata =====

    public function metadata(): JsonResponse
    {
        $provider = config('ai_gateway.provider');

        return response()->json([
            'success' => true,
            'data' => [
                'provider' => [
                    'name' => $provider['name'],
                    'base_url' => $provider['base_url'],
                    // API key TIDAK pernah didedahkan
                    'key_configured' => !empty($provider['api_key']),
                ],
                'model_routing' => config('ai_gateway.model_routing'),
                'tiers' => config('ai_gateway.tiers'),
                'credit_rules' => config('ai_gateway.credit_rules'),
                'guardrails' => config('ai_gateway.guardrails'),
                'features' => config('ai_gateway.features'),
            ],
        ]);
    }
}
