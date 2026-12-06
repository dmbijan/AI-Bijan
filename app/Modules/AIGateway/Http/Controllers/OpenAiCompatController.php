<?php

namespace App\Modules\AIGateway\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AIGateway\Models\AiModel;
use App\Modules\AIGateway\Services\GatewayService;
use App\Modules\AIGateway\Services\WalletService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * T-248: API AI serasi OpenAI untuk pelanggan.
 *
 *   POST /api/v1/ai/v1/chat/completions
 *   GET  /api/v1/ai/v1/models
 *   GET  /api/v1/ai/v1/balance
 *
 * Pengesahan melalui kunci API pelanggan (`aib_...`), bukan sesi.
 * Semua panggilan melalui GatewayService — kunci pembekal tidak pernah bocor.
 */
class OpenAiCompatController extends Controller
{
    public function __construct(private GatewayService $gateway, private WalletService $wallet) {}

    private function tenantId(): int
    {
        return (int) app(TenantContext::class)->id();
    }

    /** GET /api/v1/ai/v1/models — senarai model (tanpa kos pembekal). */
    public function models(): JsonResponse
    {
        $data = AiModel::query()->active()->orderBy('display_name')->get()
            ->map(fn (AiModel $m) => [
                'id' => $m->provider_model_id,
                'object' => 'model',
                'owned_by' => 'ai-bijan',
                'name' => $m->display_name,
                'tier' => $m->tier,
                'context_window' => (int) $m->max_context,
                'capabilities' => $m->capabilities,
            ])->values();

        return response()->json(['object' => 'list', 'data' => $data]);
    }

    /** GET /api/v1/ai/v1/balance — baki kredit dalam RM (1 kredit = RM0.01). */
    public function balance(): JsonResponse
    {
        $w = $this->wallet->get($this->tenantId());

        return response()->json([
            'object' => 'balance',
            'currency' => 'MYR',
            'credits' => (float) $w->balance,
            'available_credits' => $this->wallet->available($this->tenantId()),
            'rm' => number_format((float) $w->balance / 100, 2, '.', ''),
        ]);
    }

    /** POST /api/v1/ai/v1/chat/completions — bentuk permintaan/respons OpenAI. */
    public function chatCompletions(Request $request): JsonResponse
    {
        $d = $request->validate([
            'model' => 'required|string|max:120',
            'messages' => 'required|array|min:1',
            'messages.*.role' => 'required|in:system,user,assistant',
            'messages.*.content' => 'required|string',
            'temperature' => 'nullable|numeric|min:0|max:2',
            'max_tokens' => 'nullable|integer|min:1|max:32000',
            'stream' => 'nullable|boolean',
        ]);

        if ($request->boolean('stream')) {
            return response()->json([
                'error' => [
                    'message' => 'Streaming belum disokong pada laluan ini. Hantar stream=false.',
                    'type' => 'invalid_request_error',
                    'code' => 'stream_not_supported',
                ],
            ], 400);
        }

        $hasil = $this->gateway->call(
            $this->tenantId(),
            $d['messages'],
            'default',
            [
                'model' => $d['model'],
                'temperature' => $d['temperature'] ?? null,
                'max_output_tokens' => $d['max_tokens'] ?? 1000,
                'source_module' => 'api_v1',
                'user_id' => null,
            ]
        );

        if (! ($hasil['success'] ?? false)) {
            $mesej = (string) ($hasil['error'] ?? 'Permintaan gagal.');

            return response()->json([
                'error' => [
                    'message' => $mesej,
                    'type' => str_contains($mesej, 'kredit') ? 'insufficient_quota' : 'upstream_error',
                    'code' => str_contains($mesej, 'kredit') ? 'insufficient_quota' : 'provider_error',
                ],
            ], str_contains($mesej, 'kredit') ? 402 : 502);
        }

        $usage = $hasil['usage'] ?? [];
        $modelId = (string) $d['model'];

        return response()->json([
            'id' => 'chatcmpl-'.$hasil['correlation_id'],
            'object' => 'chat.completion',
            'created' => now()->getTimestamp(),
            'model' => $modelId,
            'choices' => [[
                'index' => 0,
                'message' => ['role' => 'assistant', 'content' => (string) $hasil['content']],
                'finish_reason' => 'stop',
            ]],
            'usage' => [
                'prompt_tokens' => (int) ($usage['input_tokens'] ?? 0),
                'completion_tokens' => (int) ($usage['output_tokens'] ?? 0),
                'total_tokens' => (int) ($usage['total_tokens'] ?? 0),
            ],
            'billing' => [
                'credits_charged' => (int) ($usage['credits_charged'] ?? 0),
                'currency' => 'MYR',
                'rm_charged' => number_format(((int) ($usage['credits_charged'] ?? 0)) / 100, 2, '.', ''),
            ],
        ]);
    }
}
