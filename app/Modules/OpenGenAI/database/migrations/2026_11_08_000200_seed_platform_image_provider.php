<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seed satu provider imej platform bagi setiap tenant yang sudah wujud.
 *
 * Tenant tidak perlu menyambungkan akaun Replicate sendiri: provider ini
 * menandakan keupayaan `image` dan menggunakan kunci API platform
 * (`config('open_gen_ai.replicate_api_key')`) semasa penjanaan. Kunci itu
 * tidak pernah disimpan dalam `gen_ai_providers` — jadi ia tidak bocor
 * melalui API pentadbir tenant.
 *
 * Migrasi hanya mencipta provider jika kunci platform dikonfigurasi; tanpa
 * kunci, tiada provider dicipta dan penjanaan imej akan gagal dengan mesej
 * yang jelas (bukan ralat 500).
 */
return new class extends Migration
{
    private const SLUG = 'replicate-platform';

    public function up(): void
    {
        if (! Schema::hasTable('gen_ai_providers') || ! Schema::hasTable('tenants')) {
            return;
        }

        $kunci = (string) config('open_gen_ai.replicate_api_key', '');

        if (trim($kunci) === '') {
            return;
        }

        $model = (string) config('open_gen_ai.image_model', 'black-forest-labs/flux-schnell');
        $kini = now();

        // ⚠️ Model GenAiProvider ada global scope tenant — gunakan query DB
        // mentah supaya seed merentas SEMUA tenant, bukan tenant semasa.
        DB::table('tenants')
            ->select('id')
            ->orderBy('id')
            ->chunkById(200, function ($tenants) use ($model, $kini) {
                foreach ($tenants as $tenant) {
                    $sudahAda = DB::table('gen_ai_providers')
                        ->where('tenant_id', $tenant->id)
                        ->where('slug', self::SLUG)
                        ->exists();

                    if ($sudahAda) {
                        continue;
                    }

                    DB::table('gen_ai_providers')->insert([
                        'tenant_id' => $tenant->id,
                        'name' => 'Replicate (platform)',
                        'slug' => self::SLUG,
                        'kind' => 'replicate',
                        'base_url' => null,
                        // Kunci platform TIDAK disimpan — dibaca daripada config.
                        'api_key' => null,
                        'default_model' => $model,
                        'is_active' => true,
                        'is_default' => false,
                        'capabilities' => json_encode(['image']),
                        'config' => null,
                        'last_error' => null,
                        'last_checked_at' => null,
                        'created_at' => $kini,
                        'updated_at' => $kini,
                    ]);
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('gen_ai_providers')) {
            return;
        }

        DB::table('gen_ai_providers')
            ->where('slug', self::SLUG)
            ->whereNull('api_key')
            ->delete();
    }
};
