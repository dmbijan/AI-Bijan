<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nombor dokumen dijana per syarikat (skop tenant), tetapi lajurnya unik untuk SELURUH sistem.
 * Jadikan unik per (tenant_id, nombor).
 *
 * ⚠️ T-247: satu-satunya jadual dalam senarai ini ialah jadual POS (pos_registers,
 * pos_sales, pos_sale_returns). Modul POS AI Bijan sudah dibuang kerana B-POS yang
 * memegang POS, jadi migrasi ini kini tiada kerja. Fail dikekalkan (bukan dibuang)
 * supaya rekod dalam jadual `migrations` di pelayan tidak menjadi yatim.
 * Invoicing dibetulkan oleh 2026_10_27_000100.
 */
return new class extends Migration
{
    /** @var array<string,string> jadual => lajur (kosong selepas T-247) */
    private array $lajur = [];

    public function up(): void
    {
        foreach ($this->lajur as $jadual => $kol) {
            if (! Schema::hasTable($jadual)) {
                continue;
            }
            Schema::table($jadual, function (Blueprint $t) use ($kol) {
                $t->dropUnique([$kol]);
                $t->unique(['tenant_id', $kol]);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->lajur as $jadual => $kol) {
            if (! Schema::hasTable($jadual)) {
                continue;
            }
            Schema::table($jadual, function (Blueprint $t) use ($kol) {
                $t->dropUnique(['tenant_id', $kol]);
                $t->unique([$kol]);
            });
        }
    }
};
