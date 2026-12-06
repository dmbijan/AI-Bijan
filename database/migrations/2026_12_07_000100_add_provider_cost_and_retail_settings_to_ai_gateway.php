<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * T-248: harga runcit = kos pembekal × pengganda (lalai 12), dikawal Super Admin.
 *
 * - ai_model_catalog: kos pembekal per token (input/output/cached) dalam RM, berasingan
 *   daripada rate runcit yang sedia ada.
 * - ai_pricing_settings: satu baris per platform — pengganda lalai, override per
 *   model, dan tetapan pembundaran. Super Admin sahaja yang boleh mengubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_model_catalog')) {
            Schema::table('ai_model_catalog', function (Blueprint $table) {
                if (! Schema::hasColumn('ai_model_catalog', 'provider_cost_input')) {
                    $table->decimal('provider_cost_input', 12, 8)->nullable()->after('output_rate');
                }
                if (! Schema::hasColumn('ai_model_catalog', 'provider_cost_output')) {
                    $table->decimal('provider_cost_output', 12, 8)->nullable()->after('provider_cost_input');
                }
                if (! Schema::hasColumn('ai_model_catalog', 'provider_cost_cached')) {
                    $table->decimal('provider_cost_cached', 12, 8)->nullable()->after('provider_cost_output');
                }
                if (! Schema::hasColumn('ai_model_catalog', 'retail_multiplier')) {
                    $table->decimal('retail_multiplier', 6, 2)->nullable()->after('provider_cost_cached');
                }
            });
        }

        if (! Schema::hasTable('ai_pricing_settings')) {
            Schema::create('ai_pricing_settings', function (Blueprint $table) {
                $table->id();
                $table->decimal('default_multiplier', 6, 2)->default(12);
                $table->decimal('minimum_charge', 10, 4)->default(0.01);
                $table->boolean('round_up_to_sen')->default(true);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });

            DB::table('ai_pricing_settings')->insert([
                'default_multiplier' => 12,
                'minimum_charge' => 0.01,
                'round_up_to_sen' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_pricing_settings');
        if (Schema::hasTable('ai_model_catalog')) {
            Schema::table('ai_model_catalog', function (Blueprint $table) {
                $table->dropColumn(['provider_cost_input', 'provider_cost_output', 'provider_cost_cached', 'retail_multiplier']);
            });
        }
    }
};
