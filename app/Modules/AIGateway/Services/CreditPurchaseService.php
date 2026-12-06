<?php

namespace App\Modules\AIGateway\Services;

use App\Modules\AIGateway\Models\AiCreditPackage;
use App\Modules\AIGateway\Models\AiCreditWallet;
use App\Modules\Billing\Models\BillingCharge;
use App\Modules\Billing\Services\ChipService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * T-248: beli pakej kredit AI melalui CHIP.
 *
 *  1. Pelanggan pilih pakej → cipta `billing_charges` (kind = topup) + invois CHIP
 *  2. Webhook CHIP yang DISAHKAN memanggil `kreditkanSelepasBayaran()`
 *  3. Kredit masuk wallet + ledger `top_up` — sekali sahaja (idempoten)
 *
 * ⚠️ Kredit TIDAK pernah diberi daripada respons pelayar. Hanya webhook.
 */
class CreditPurchaseService
{
    public function __construct(
        private ChipService $chip,
        private WalletService $wallet,
    ) {}

    /** @return array<string, mixed> */
    public function pakejAktif(): array
    {
        return AiCreditPackage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (AiCreditPackage $p) => $p->toPublicArray())
            ->all();
    }

    public function pakej(string $code): ?AiCreditPackage
    {
        return AiCreditPackage::query()->where('code', $code)->where('is_active', true)->first();
    }

    /**
     * Cipta invois CHIP untuk pakej kredit.
     *
     * @return array{charge: BillingCharge, checkout_url: string}
     */
    public function ciptaInvois(
        int $tenantId,
        string $pakejCode,
        string $email,
        ?string $nama = null,
        ?string $telefon = null,
        array $url = []
    ): array {
        $pakej = $this->pakej($pakejCode);
        if ($pakej === null) {
            throw new RuntimeException("Pakej kredit '{$pakejCode}' tiada atau tidak aktif.");
        }

        if (! $this->chip->dikonfigurasi()) {
            throw new RuntimeException('CHIP belum dikonfigurasi — pembayaran kredit tidak tersedia.');
        }

        // Period key unik per cubaan: satu tenant boleh beli beberapa kali sebulan.
        $period = 'T'.now()->format('YmdHis').'-'.Str::lower(Str::random(4));

        $invois = $this->chip->ciptaInvois([
            'email' => $email,
            'full_name' => $nama,
            'phone' => $telefon,
            'amount' => (float) $pakej->price,
            'currency' => 'MYR',
            'reference' => sprintf('AIK-%d-%s', $tenantId, $period),
            'product_name' => "Kredit AI Bijan — {$pakej->name}",
            'success_url' => $url['success'] ?? config('billing.urls.success'),
            'failure_url' => $url['failure'] ?? config('billing.urls.failure'),
            'cancel_url' => $url['cancel'] ?? config('billing.urls.failure'),
            'metadata' => [
                'tenant_id' => $tenantId,
                'kind' => BillingCharge::KIND_TOPUP,
                'credit_package' => $pakej->code,
            ],
        ]);

        $charge = BillingCharge::create([
            'tenant_id' => $tenantId,
            'billing_subscription_id' => null,
            'chip_purchase_id' => $invois['id'] ?: null,
            'chip_checkout_url' => $invois['checkout_url'] ?: null,
            'status' => BillingCharge::STATUS_PENDING,
            'kind' => BillingCharge::KIND_TOPUP,
            'period_key' => $period,
            'amount' => (float) $pakej->price,
            'currency' => 'MYR',
            'chip_payload' => [
                'id' => $invois['id'],
                'status' => $invois['status'],
                'pecahan' => ['kredit' => $pakej->code, 'kredit_jumlah' => $pakej->jumlahKredit()],
            ],
        ]);

        return ['charge' => $charge, 'checkout_url' => (string) $charge->chip_checkout_url];
    }

    /**
     * Kreditkan wallet selepas CHIP sahkan bayaran. Idempoten — selamat
     * dipanggil berbilang kali untuk charge yang sama.
     *
     * @return bool true jika kredit baru ditambah
     */
    public function kreditkanSelepasBayaran(BillingCharge $cas): bool
    {
        return DB::transaction(function () use ($cas) {
            $cas = BillingCharge::withoutGlobalScope('tenant')->lockForUpdate()->find($cas->id);
            if ($cas === null || $cas->sudahDibayar()) {
                return false;
            }

            $kodPakej = $cas->chip_payload['pecahan']['kredit'] ?? null;
            $pakej = $kodPakej ? AiCreditPackage::query()->where('code', $kodPakej)->first() : null;

            // Pakej yang sudah dinyahaktifkan masih mesti dihormati — kredit
            // yang sudah dibayar tidak boleh hilang. Jika tiada, guna RM = kredit.
            $kredit = $pakej ? $pakej->jumlahKredit() : (int) round(((float) $cas->amount) * 100);

            $cas->update([
                'status' => BillingCharge::STATUS_PAID,
                'paid_at' => now(),
                'failed_at' => null,
                'failure_reason' => null,
            ]);

            $this->wallet->topUp($cas->tenant_id, (float) $kredit, [
                'reference' => 'CHIP:'.$cas->chip_purchase_id,
                'description' => 'Beli kredit AI — '.($pakej?->name ?? 'RM'.number_format((float) $cas->amount, 2)),
            ]);

            return true;
        });
    }

    /**
     * Refund top-up — tarik balik kredit yang dibayar. Idempoten melalui
     * status `refunded` pada charge (dikendalikan pemanggil).
     */
    public function tarikBalikKredit(BillingCharge $cas): void
    {
        $kodPakej = $cas->chip_payload['pecahan']['kredit'] ?? null;
        $pakej = $kodPakej ? AiCreditPackage::query()->where('code', $kodPakej)->first() : null;
        $kredit = $pakej ? $pakej->jumlahKredit() : (int) round(((float) $cas->amount) * 100);

        $this->wallet->tarikBalik(
            $cas->tenant_id,
            (float) $kredit,
            'Refund kredit AI — CHIP:'.$cas->chip_purchase_id
        );
    }

    /**
     * Baki + ringkasan kredit untuk paparan pelanggan (tanpa kos pembekal).
     *
     * @return array<string, mixed>
     */
    public function ringkasan(int $tenantId): array
    {
        $wallet = AiCreditWallet::forTenant($tenantId);

        return [
            'balance' => (float) $wallet->balance,
            'available' => $this->wallet->available($tenantId),
            'period_quota' => (float) $wallet->period_quota,
            'used_this_period' => (float) $wallet->used_this_period,
            'currency' => $wallet->currency,
            'kredit_per_rm' => 100,
        ];
    }
}
