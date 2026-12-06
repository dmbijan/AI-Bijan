<?php

namespace App\Modules\SocialBridge\Services\Connectors;

use App\Modules\SocialBridge\Models\SocialAccount;
use App\Modules\SocialBridge\Models\SocialPostTarget;

/**
 * T-248 Fasa 5: satu penyambung per platform.
 *
 * Kontrak:
 *  - `siar()` mesti memulangkan `ok=false` + `ralat` bila platform menolak.
 *    JANGAN tanda berjaya tanpa id sebenar daripada platform.
 *  - `metrik()` pilihan — platform yang tiada API metrik pulangkan [].
 */
interface PlatformConnector
{
    public function platform(): string;

    /** @return array{ok: bool, external_id?: string, external_url?: string, ralat?: string} */
    public function siar(SocialAccount $akaun, SocialPostTarget $sasaran): array;

    /** @return array<string, mixed> */
    public function metrik(SocialPostTarget $sasaran): array;
}
