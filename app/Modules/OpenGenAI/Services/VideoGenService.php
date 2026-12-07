<?php

namespace App\Modules\OpenGenAI\Services;

use App\Models\Tenant;
use App\Modules\OpenGenAI\Models\GenAiJob;
use App\Modules\OpenGenAI\Models\GenAiProvider;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * VideoGenService — penjanaan video teks-ke-video secara async.
 *
 * Aliran Replicate untuk model video tidak selesai dalam satu permintaan:
 *  1. `hantar()`   — hantar prediksi dengan `Prefer: respond-async`, simpan
 *                    job + prediction_id, status kekal `running`.
 *  2. `semak()`    — GET `/predictions/{id}` dan kemas kini job.
 *  3. `pollTertunggak()` — dipanggil penjadual setiap minit per tenant.
 *
 * Semua kerja dijalankan dalam konteks tenant (`TenantContext::runAs`) supaya
 * model ber-scope tenant (GenAiJob, VideoProject) boleh dibaca/ditulis.
 */
class VideoGenService
{
    public function __construct(
        private GenAiService $genai,
        private TenantContext $ctx,
    ) {}

    /**
     * Hantar satu penjanaan video (async).
     *
     * @param  array<string, mixed>  $opt  model, input, task_type, correlation_id
     * @return array{success: bool, job: ?GenAiJob, prediction_id: ?string, error: ?string}
     */
    public function hantar(int $tenantId, string $prompt, array $opt = []): array
    {
        $prompt = trim($prompt);

        if ($prompt === '') {
            return $this->gagal('Prompt tidak boleh kosong.');
        }

        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            return $this->gagal('Tenant tidak dijumpai.');
        }

        return $this->ctx->runAs($tenant, function () use ($prompt, $opt) {
            $had = $this->hadBulanan();

            if ($had !== null && $this->bilanganBulanIni() >= $had) {
                return $this->gagal("Monthly AI video limit reached ({$had} videos).");
            }

            $pilihan = array_merge([
                'wait' => false,
                'model' => (string) config('open_gen_ai.video_model', 'wan-video/wan-2.5-t2v-fast'),
                'task_type' => 'video_text_to_video',
            ], $opt);

            // Hanya provider yang benar-benar menyokong kemahiran video; jika
            // tiada, guna kunci platform daripada konfigurasi (jika ada).
            // Kunci tidak pernah dicetak.
            $provider = $this->genai->pilihProvider(GenAiJob::KEMAHRIRAN_VIDEO, $pilihan);

            if (! $provider || ! $provider->menyokong(GenAiJob::KEMAHRIRAN_VIDEO)) {
                $provider = $this->providerPlatform();

                if (! $provider) {
                    return $this->gagal('Tiada provider AI video aktif. Sambungkan provider Replicate atau tetapkan kunci platform.');
                }
            }

            $pilihan['provider'] = $provider;

            try {
                $hasil = $this->genai->video($prompt, $pilihan);
            } catch (Throwable $e) {
                Log::warning('VideoGen: hantar gagal', ['error' => $e->getMessage()]);

                return $this->gagal($e->getMessage());
            }

            $job = $hasil['job'] ?? null;
            $predictionId = $job?->output_meta['prediction_id'] ?? null;

            if (! ($hasil['success'] ?? false) || ! $job || ! $predictionId) {
                return $this->gagal($hasil['error'] ?? 'Prediksi video tidak diterima.');
            }

            return [
                'success' => true,
                'job' => $job->fresh(),
                'prediction_id' => (string) $predictionId,
                'error' => null,
            ];
        });
    }

    /**
     * Semak satu prediksi yang masih berjalan dan kemas kini job.
     */
    public function semak(GenAiJob $job): GenAiJob
    {
        $predictionId = $job->output_meta['prediction_id'] ?? null;

        if (! $predictionId) {
            return $job;
        }

        $tenant = Tenant::find($job->tenant_id);

        if (! $tenant) {
            return $job;
        }

        return $this->ctx->runAs($tenant, function () use ($job, $predictionId) {
            $kunci = $this->kunciUntuk($job);

            if ($kunci === '') {
                Log::warning('VideoGen: tiada kunci Replicate untuk semak', ['job_id' => $job->id]);

                return $job;
            }

            $base = rtrim((string) config('open_gen_ai.replicate_base_url', 'https://api.replicate.com/v1'), '/');

            try {
                $response = Http::withHeaders([
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer '.$kunci,
                ])->timeout((int) config('open_gen_ai.timeout_seconds', 120))
                    ->get($base.'/predictions/'.$predictionId);
            } catch (Throwable $e) {
                Log::warning('VideoGen: semak gagal', ['job_id' => $job->id, 'error' => $e->getMessage()]);

                return $job;
            }

            if (! $response->successful()) {
                Log::warning('VideoGen: semak HTTP gagal', ['job_id' => $job->id, 'status' => $response->status()]);

                return $job;
            }

            $data = $response->json();
            $status = $data['status'] ?? null;
            $output = $data['output'] ?? null;
            $url = is_array($output) ? ($output[0] ?? null) : $output;

            $meta = array_merge($job->output_meta ?? [], [
                'prediction_id' => $predictionId,
                'status' => $status,
                'metrics' => $data['metrics'] ?? [],
            ]);

            if ($status === 'succeeded') {
                $job->update([
                    'status' => GenAiJob::STATUS_SUCCEEDED,
                    'output_url' => is_string($url) ? $url : $job->output_url,
                    'output_text' => is_string($output) ? $output : null,
                    'output_meta' => $meta,
                    'error_message' => null,
                    'cost_rm' => $this->kiraKos($data),
                    'completed_at' => now(),
                ]);
            } elseif (in_array($status, ['failed', 'canceled'], true)) {
                $job->update([
                    'status' => GenAiJob::STATUS_FAILED,
                    'output_meta' => $meta,
                    'error_message' => (string) ($data['error'] ?? ('Prediksi video '.$status.'.')),
                    'completed_at' => now(),
                ]);
            } else {
                // starting / processing — kekal running.
                $job->update([
                    'status' => GenAiJob::STATUS_RUNNING,
                    'output_meta' => $meta,
                ]);
            }

            return $job->fresh();
        });
    }

    /**
     * Semak semua job video tenant yang masih berjalan.
     *
     * @return array{checked: int, succeeded: int, failed: int, still_running: int}
     */
    public function pollTertunggak(int $tenantId, int $limit = 10): array
    {
        $tenant = Tenant::find($tenantId);

        if (! $tenant) {
            return ['checked' => 0, 'succeeded' => 0, 'failed' => 0, 'still_running' => 0];
        }

        return $this->ctx->runAs($tenant, function () use ($limit) {
            $keputusan = ['checked' => 0, 'succeeded' => 0, 'failed' => 0, 'still_running' => 0];

            $jobs = GenAiJob::query()
                ->where('capability', GenAiJob::KEMAHRIRAN_VIDEO)
                ->where('status', GenAiJob::STATUS_RUNNING)
                ->orderBy('id')
                ->limit(max(1, $limit))
                ->get();

            foreach ($jobs as $job) {
                if (empty($job->output_meta['prediction_id'])) {
                    continue;
                }

                $keputusan['checked']++;
                $selepas = $this->semak($job);

                match ($selepas->status) {
                    GenAiJob::STATUS_SUCCEEDED => $keputusan['succeeded']++,
                    GenAiJob::STATUS_FAILED => $keputusan['failed']++,
                    default => $keputusan['still_running']++,
                };
            }

            return $keputusan;
        });
    }

    /**
     * Had video AI sebulan (null = tiada had).
     */
    public function hadBulanan(): ?int
    {
        $had = (int) config('open_gen_ai.video.monthly_cap', 20);

        return $had > 0 ? $had : null;
    }

    /**
     * Bilangan video AI yang sudah dijanjikan bulan ini (semua status kecuali batal).
     */
    public function bilanganBulanIni(): int
    {
        return GenAiJob::query()
            ->where('capability', GenAiJob::KEMAHRIRAN_VIDEO)
            ->where('created_at', '>=', now()->startOfMonth())
            ->whereNotIn('status', [GenAiJob::STATUS_CANCELLED])
            ->count();
    }

    /**
     * Provider platform sementara (kunci daripada config, bukan DB).
     */
    public function providerPlatform(): ?GenAiProvider
    {
        $kunci = (string) config('open_gen_ai.replicate_api_key', '');

        if ($kunci === '') {
            return null;
        }

        $provider = new GenAiProvider([
            'tenant_id' => $this->ctx->id(),
            'name' => 'Replicate (platform)',
            'slug' => 'replicate-platform',
            'kind' => GenAiProvider::KIND_REPLICATE,
            'base_url' => (string) config('open_gen_ai.replicate_base_url', 'https://api.replicate.com/v1'),
            'api_key' => $kunci,
            'default_model' => (string) config('open_gen_ai.video_model', 'wan-video/wan-2.5-t2v-fast'),
            'is_active' => true,
        ]);

        return $provider;
    }

    /**
     * Kunci untuk semak prediksi: provider job dahulu, kemudian platform.
     */
    protected function kunciUntuk(GenAiJob $job): string
    {
        $provider = $job->provider;

        if ($provider && $provider->kunciApi() !== '') {
            return $provider->kunciApi();
        }

        return (string) config('open_gen_ai.replicate_api_key', '');
    }

    /**
     * Kos jejak (RM) daripada metrik Replicate.
     *
     * @param  array<string, mixed>  $data
     */
    protected function kiraKos(array $data): float
    {
        $saat = (float) ($data['metrics']['predict_time'] ?? $data['metrics']['total_time'] ?? 0);
        $kadar = (float) config('open_gen_ai.video.cost_per_second', 0.03);

        return round($saat * $kadar, 6);
    }

    /**
     * @return array{success: false, job: null, prediction_id: null, error: string}
     */
    protected function gagal(string $mesej): array
    {
        return ['success' => false, 'job' => null, 'prediction_id' => null, 'error' => $mesej];
    }
}
