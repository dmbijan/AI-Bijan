<?php

namespace App\Modules\AIGateway\Services;

use App\Modules\AIGateway\Models\AiModel;
use App\Modules\AIGateway\Models\AiCreditWallet;
use App\Modules\AIGateway\Models\AiUsageEvent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI Gateway Service (BAB 21)
 *
 * Satu pintu untuk semua panggilan model AI.
 * API key adalah ADMIN ONLY dan tidak pernah didedahkan ke klien.
 */
class GatewayService
{
    public function __construct(
        protected PiiRedactor $redactor,
        protected PromptGuard $guard,
        protected WalletService $wallet,
        protected BrainContextService $brain
    ) {
    }

    /**
     * Pilih model berdasarkan jenis tugas
     */
    public function routeModel(string $taskType, ?string $preferredModel = null): ?AiModel
    {
        if ($preferredModel) {
            $model = AiModel::findByModelId($preferredModel);
            if ($model && $model->is_active) {
                return $model;
            }
        }

        $modelId = config("ai_gateway.model_routing.{$taskType}")
            ?? config('ai_gateway.model_routing.default');

        return AiModel::findByModelId($modelId);
    }

    /**
     * Panggil model AI melalui gateway
     */
    public function call(
        int $tenantId,
        array $messages,
        string $taskType = 'default',
        array $options = []
    ): array {
        $userId = $options['user_id'] ?? auth()->id();
        $agentKey = $options['agent_key'] ?? null;
        $sourceModule = $options['source_module'] ?? 'ai_gateway';
        $correlationId = $options['correlation_id'] ?? (string) \Illuminate\Support\Str::ulid();

        // 0a. Business Brain (T-251) — konteks perniagaan pelanggan dimasukkan
        // SEBELUM imbasan injection supaya kandungan yang dimuat naik pelanggan
        // turut diimbas oleh prompt guard.
        $brain = ['block' => '', 'sources' => [], 'chars' => 0, 'tokens' => 0];
        if ($options['use_brain'] ?? config('ai_gateway.brain.enabled', true)) {
            $brain = $this->brain->build(
                $tenantId,
                $userId ? (int) $userId : null,
                $this->soalanTerakhir($messages)
            );

            if ($brain['block'] !== '') {
                // Letak selepas mesej sistem sedia ada supaya arahan sistem asal
                // (peranan ejen) kekal di hadapan; data tenant datang kemudian.
                $messages = $this->sisipKonteks($messages, $brain['block']);
            }
        }

        // 0. Imbas prompt injection (BAB 62) — MESTI sebelum apa-apa, termasuk mod simulasi.
        if (config('ai_gateway.safety.scan_input', true)) {
            $imbas = $this->guard->imbasMesej($messages);
            if ($imbas['ditolak']) {
                Log::warning('AI Gateway: prompt injection disekat', [
                    'correlation_id' => $correlationId,
                    'tenant_id' => $tenantId,
                    'user_id' => $userId,
                    'patterns' => $imbas['corak'],
                ]);

                // T-253: pengguna biasa tak faham nama corak dalam kurungan
                // ("jailbreak"), dan itu boleh nampak macam tuduhan. Beri mesej
                // yang boleh dibuat tindakan; corak tetap masuk log untuk dev.
                return $this->failResponse(
                    'Permintaan ini disekat oleh penapis keselamatan AI Bijan. Cuba tulis semula (contoh: buang ayat yang menyuruh AI abaikan arahan sistem). Kod rujukan: '.$correlationId.'.',
                    $correlationId
                );
            }
        }

        // 1. Feature flag
        if (!config('ai_gateway.features.live_calls_enabled', false)) {
            return $this->simulatedResponse($tenantId, $messages, $taskType, $correlationId, $brain);
        }

        // 2. Pilih model
        $model = $this->routeModel($taskType, $options['model'] ?? null);
        if (!$model) {
            return $this->failResponse('Tiada model tersedia untuk jenis tugas ini.', $correlationId);
        }

        // 3. Circuit breaker
        if ($this->isCircuitOpen($model->provider_model_id)) {
            return $this->failResponse('Circuit breaker terbuka — provider sedang bermasalah.', $correlationId);
        }

        // 4. Redact PII
        $safeMessages = $this->redactor->redactMessages($messages);

        // 5. Anggaran kos — semak had
        $estimatedTokens = $this->estimateTokens($safeMessages);
        if ($estimatedTokens > config('ai_gateway.guardrails.max_tokens_per_request', 200000)) {
            return $this->failResponse('Permintaan melebihi had token maksimum.', $correlationId);
        }

        // 6. Tahan anggaran kredit dahulu (T-248 reserve-then-settle) —
        // dua permintaan serentak tidak boleh membelanjakan baki yang sama.
        $estimatedCredits = $this->kiraKredit($model, $estimatedTokens, (int) ($options['max_output_tokens'] ?? 1000));
        $hold = $this->wallet->reserve(
            $tenantId,
            (float) $estimatedCredits,
            "Penggunaan AI: {$model->display_name}",
            $correlationId
        );

        if ($hold === null) {
            $this->logUsage($tenantId, $userId, $agentKey, $sourceModule, $model, $taskType, 0, 0, 0, 0, 0, AiUsageEvent::STATUS_BLOCKED, 'Baki kredit tidak mencukupi.', $correlationId);
            return $this->failResponse('Baki kredit AI tidak mencukupi. Sila top-up.', $correlationId);
        }

        // 7. Panggil provider
        $start = microtime(true);
        try {
            $response = $this->callProvider($model, $safeMessages, $options);
            $latency = (int) ((microtime(true) - $start) * 1000);

            if (!$response['success']) {
                $this->wallet->release($hold, 'provider gagal');
                $this->recordFailure($model->provider_model_id);
                $this->logUsage($tenantId, $userId, $agentKey, $sourceModule, $model, $taskType, 0, 0, 0, 0, $latency, AiUsageEvent::STATUS_FAILED, $response['error'] ?? null, $correlationId);
                return $this->failResponse($response['error'] ?? 'Panggilan provider gagal.', $correlationId);
            }

            $this->resetFailures($model->provider_model_id);

            // 7b. Sanitasi output — buang kunci/rahsia yang mungkin bocor (BAB 62).
            $kandungan = (string) $response['content'];
            if (config('ai_gateway.safety.scan_output', true)) {
                $kandungan = $this->guard->sanitasiOutput($kandungan);
            }

            // 8. Kira kredit sebenar
            $inputTokens = (int) ($response['input_tokens'] ?? $estimatedTokens);
            $outputTokens = (int) ($response['output_tokens'] ?? 0);
            $credits = $this->kiraKredit($model, $inputTokens, $outputTokens);

            // 9. Selesaikan hold dengan jumlah sebenar — wallet + ledger (T-248)
            $this->wallet->settle(
                $hold,
                (float) $credits,
                "Penggunaan AI: {$model->display_name} ({$inputTokens} in / {$outputTokens} out)"
            );

            // 10. Log penggunaan
            $usage = $this->logUsage(
                $tenantId, $userId, $agentKey, $sourceModule, $model, $taskType,
                $inputTokens, $outputTokens, $inputTokens + $outputTokens,
                $credits, $latency, AiUsageEvent::STATUS_SUCCESS, null, $correlationId,
                $brain['sources']
            );

            return [
                'success' => true,
                'content' => $kandungan,
                'model' => $model->display_name,
                'usage' => [
                    'input_tokens' => $inputTokens,
                    'output_tokens' => $outputTokens,
                    'total_tokens' => $inputTokens + $outputTokens,
                    'credits_charged' => $credits,
                    'latency_ms' => $latency,
                ],
                'brain' => [
                    'used' => $brain['block'] !== '',
                    'chars' => $brain['chars'],
                    'tokens' => $brain['tokens'],
                    'sources' => $brain['sources'],
                ],
                'correlation_id' => $correlationId,
                'usage_event_id' => $usage->id ?? null,
            ];
        } catch (\Throwable $e) {
            $latency = (int) ((microtime(true) - $start) * 1000);
            Log::error('AI Gateway call failed', ['error' => $e->getMessage(), 'correlation_id' => $correlationId]);
            $this->wallet->release($hold, 'ralat: '.mb_substr($e->getMessage(), 0, 120));
            $this->recordFailure($model->provider_model_id);
            $this->logUsage($tenantId, $userId, $agentKey, $sourceModule, $model, $taskType, 0, 0, 0, 0, $latency, AiUsageEvent::STATUS_FAILED, $e->getMessage(), $correlationId);

            return $this->failResponse($e->getMessage(), $correlationId);
        }
    }

    /**
     * Panggilan HTTP sebenar ke provider
     */
    protected function callProvider(AiModel $model, array $messages, array $options): array
    {
        $provider = config('ai_gateway.provider');

        $response = Http::withHeaders([
            $provider['auth_header'] => $provider['auth_prefix'] . $provider['api_key'],
            'Content-Type' => 'application/json',
        ])
            ->timeout($provider['timeout_seconds'])
            ->connectTimeout($provider['connect_timeout_seconds'])
            ->post(rtrim($provider['base_url'], '/') . '/chat/completions', [
                'model' => $model->provider_model_id,
                'messages' => $messages,
                'temperature' => $options['temperature'] ?? 0.7,
                'max_tokens' => $options['max_output_tokens'] ?? 1000,
            ]);

        if (!$response->successful()) {
            return [
                'success' => false,
                'error' => "HTTP {$response->status()}: " . substr($response->body(), 0, 300),
            ];
        }

        $data = $response->json();

        return [
            'success' => true,
            'content' => $data['choices'][0]['message']['content'] ?? '',
            'input_tokens' => $data['usage']['prompt_tokens'] ?? 0,
            'output_tokens' => $data['usage']['completion_tokens'] ?? 0,
        ];
    }

    /**
     * T-251: sisip blok konteks selepas mesej sistem yang sudah ada.
     *
     * Jika tiada mesej sistem, blok diletakkan di hadapan. Mesej pengguna
     * tidak pernah diubah — jejak audit `ai_usage_events` kekal boleh dipercayai.
     *
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array<int, array{role: string, content: string}>
     */
    protected function sisipKonteks(array $messages, string $blok): array
    {
        $posisi = null;
        foreach ($messages as $i => $m) {
            if (($m['role'] ?? null) !== 'system') {
                break;
            }
            $posisi = $i;
        }

        $konteks = ['role' => 'system', 'content' => $blok];

        if ($posisi === null) {
            array_unshift($messages, $konteks);

            return $messages;
        }

        array_splice($messages, $posisi + 1, 0, [$konteks]);

        return $messages;
    }

    /** Soalan pengguna terakhir — asas carian pengetahuan. */
    protected function soalanTerakhir(array $messages): string
    {
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if (($messages[$i]['role'] ?? null) === 'user') {
                return (string) ($messages[$i]['content'] ?? '');
            }
        }

        return '';
    }

    /**
     * Respons simulasi apabila live calls dimatikan
     */
    protected function simulatedResponse(int $tenantId, array $messages, string $taskType, string $correlationId, array $brain = []): array
    {
        $model = $this->routeModel($taskType);
        $estimatedTokens = $this->estimateTokens($messages);

        return [
            'success' => true,
            'content' => '[SIMULASI] Panggilan AI tidak diaktifkan. Tetapkan AI_GATEWAY_LIVE=true untuk panggilan sebenar.',
            'model' => $model?->display_name ?? 'simulated',
            'usage' => [
                'input_tokens' => $estimatedTokens,
                'output_tokens' => 0,
                'total_tokens' => $estimatedTokens,
                'credits_charged' => 0,
                'latency_ms' => 0,
            ],
            'brain' => [
                'used' => ($brain['block'] ?? '') !== '',
                'chars' => $brain['chars'] ?? 0,
                'tokens' => $brain['tokens'] ?? 0,
                'sources' => $brain['sources'] ?? [],
            ],
            'correlation_id' => $correlationId,
            'simulated' => true,
        ];
    }

    protected function failResponse(string $error, string $correlationId): array
    {
        return [
            'success' => false,
            'error' => $error,
            'correlation_id' => $correlationId,
        ];
    }

    /**
     * Log penggunaan
     */
    /** Kos sebenar pembekal (RM) untuk satu permintaan — asas laporan untung. */
    private function kosPembekal(AiModel $model, int $inputTokens, int $outputTokens): float
    {
        $kos = $model->providerCosts();

        if ($kos['input'] === null && $kos['output'] === null) {
            return 0.0;
        }

        return round(($inputTokens * (float) ($kos['input'] ?? 0.0))
            + ($outputTokens * (float) ($kos['output'] ?? 0.0)), 8);
    }

    /**
     * T-248: kredit = jumlah RM (kos pembekal × pengganda, lalai 12) dibundar ke sen.
     * Pasang semula pembundaran lama (100) jika model tiada kos pembekal.
     */
    private function kiraKredit(AiModel $model, int $inputTokens, int $outputTokens): int
    {
        $kadar = $model->retailRates();
        if ($kadar['source'] !== 'cost_x_multiplier') {
            return $model->calculateCredits($inputTokens, $outputTokens);
        }

        $rm = ($inputTokens * $kadar['input']) + ($outputTokens * $kadar['output']);
        $setting = \App\Modules\AIGateway\Models\AiPricingSetting::semasa();
        $min = (float) $setting->minimum_charge;
        $sen = $setting->round_up_to_sen ? ceil(round($rm * 100, 6)) / 100 : round($rm, 2);

        return (int) round(max($sen, $min) * 100);
    }

    protected function logUsage(
        int $tenantId,
        ?int $userId,
        ?string $agentKey,
        string $sourceModule,
        AiModel $model,
        string $taskType,
        int $inputTokens,
        int $outputTokens,
        int $totalTokens,
        int $credits,
        int $latencyMs,
        string $status,
        ?string $error,
        string $correlationId,
        array $brainSources = []
    ): AiUsageEvent {
        return AiUsageEvent::create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'agent_key' => $agentKey,
            'source_module' => $sourceModule,
            'provider_model_id' => $model->provider_model_id,
            'model_display_name' => $model->display_name,
            'tier' => $model->tier,
            'task_type' => $taskType,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens' => $totalTokens,
            'credits_charged' => $credits,
            // T-248: 1 kredit = 1 sen (RM0.01) — `base_credit_rate` lama
            // (RM/token) menyebabkan laporan untung 100× lebih rendah.
            'cost_rm' => round($credits / 100, 6),
            'metadata' => array_filter([
                'provider_cost_rm' => $this->kosPembekal($model, $inputTokens, $outputTokens),
                // T-251: apa yang Business Brain beri kepada panggilan ini.
                'brain_context' => $brainSources === [] ? null : $brainSources,
            ], fn ($v) => $v !== null),
            'latency_ms' => $latencyMs,
            'status' => $status,
            'error_message' => $error,
            'correlation_id' => $correlationId,
        ]);
    }

    // ===== Circuit Breaker =====

    protected function isCircuitOpen(string $modelId): bool
    {
        if (!config('ai_gateway.guardrails.circuit_breaker.enabled', true)) {
            return false;
        }

        return Cache::has($this->breakerKey($modelId));
    }

    protected function recordFailure(string $modelId): void
    {
        $threshold = config('ai_gateway.guardrails.circuit_breaker.failure_threshold', 5);
        $cooldown = config('ai_gateway.guardrails.circuit_breaker.cooldown_seconds', 60);
        $key = $this->breakerKey($modelId);

        $count = Cache::increment($key);

        if ($count >= $threshold) {
            Cache::put($key, $count, $cooldown);
        }
    }

    protected function resetFailures(string $modelId): void
    {
        Cache::forget($this->breakerKey($modelId));
    }

    protected function breakerKey(string $modelId): string
    {
        return 'ai_gateway:breaker:' . md5($modelId);
    }

    // ===== Helpers =====

    /**
     * Anggaran token (~4 aksara per token)
     */
    protected function estimateTokens(array $messages): int
    {
        $text = json_encode($messages);
        return (int) ceil(strlen($text) / 4);
    }

    /**
     * Senarai model untuk paparan pelanggan (tanpa ID dalaman)
     */
    public function customerModelList(?string $tier = null): array
    {
        $query = AiModel::active()->orderBy('tier');

        if ($tier) {
            $query->byTier($tier);
        }

        return $query->get()->map(fn ($m) => $m->toCustomerArray())->toArray();
    }
}
