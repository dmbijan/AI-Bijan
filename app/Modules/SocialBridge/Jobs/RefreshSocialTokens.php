<?php

namespace App\Modules\SocialBridge\Jobs;

use App\Models\Tenant;
use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Services\OAuthService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Refresh social account tokens that expire within 7 days.
 *
 * SCHEDULE NEEDED: add to routes/console.php once the integration step owns it
 * (this file is edited by another agent on branch t251b, so it is NOT touched
 * here). Suggested:
 *
 *     use App\Modules\SocialBridge\Jobs\RefreshSocialTokens;
 *     Schedule::job(new RefreshSocialTokens)->hourly()->name('social-bridge-refresh')->withoutOverlapping();
 *
 * The job runs per tenant because `SocialAccount` has a global tenant scope;
 * it must be queued (QUEUE_CONNECTION=database in production) so a provider
 * hiccup never blocks a web request.
 */
class RefreshSocialTokens implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300, 900];

    /** Jendela segar: akaun yang tamat tempoh dalam 7 hari. */
    public const HARI_SEBELUM_SEGAR = 7;

    public function handle(OAuthService $oauth): void
    {
        $ctx = app(TenantContext::class);
        $disegar = 0;
        $gagal = 0;

        // Tenant::query() tiada global scope; proses setiap satu dalam konteksnya.
        Tenant::query()->whereIn('status', ['trial', 'active', 'past_due'])->each(function (Tenant $tenant) use ($ctx, $oauth, &$disegar, &$gagal) {
            $ctx->runAs($tenant, function () use ($oauth, &$disegar, &$gagal) {
                SocialAccount::query()
                    ->whereIn('platform', OAuthService::PLATFORMS)
                    ->where('status', SocialAccount::STATUS_ACTIVE)
                    ->whereNotNull('token_expires_at')
                    ->where('token_expires_at', '<=', now()->addDays(self::HARI_SEBELUM_SEGAR))
                    ->each(function (SocialAccount $akaun) use ($oauth, &$disegar, &$gagal) {
                        if ($oauth->segarkan($akaun)) {
                            $disegar++;
                        } else {
                            $gagal++;
                        }
                    });
            });
        });

        if ($disegar > 0 || $gagal > 0) {
            Log::info('SocialBridge: RefreshSocialTokens selesai', ['disegar' => $disegar, 'gagal' => $gagal]);
        }
    }
}
