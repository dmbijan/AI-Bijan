<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * T-248: pakej kredit AI yang dibeli pelanggan.
 *
 * 1 kredit = RM0.01 (100 kredit = RM1). Pakej menjual nilai kredit pada harga
 * runcit; kos pembekal TIDAK disimpan di sini — ia dikira daripada
 * `ai_model_catalog` × pengganda semasa.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_credit_packages')) {
            Schema::create('ai_credit_packages', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name', 120);
                $table->decimal('price', 10, 2);
                $table->unsignedInteger('credits');
                $table->unsignedInteger('bonus_credits')->default(0);
                $table->unsignedSmallInteger('validity_days')->default(0);
                $table->boolean('is_promo')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            DB::table('ai_credit_packages')->insert([
                ['code' => 'starter-rm50', 'name' => 'RM50 kredit', 'price' => 50, 'credits' => 5000, 'bonus_credits' => 0, 'validity_days' => 0, 'is_active' => true, 'sort_order' => 10, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'growth-rm250', 'name' => 'RM250 kredit', 'price' => 250, 'credits' => 25000, 'bonus_credits' => 1250, 'validity_days' => 0, 'is_active' => true, 'sort_order' => 20, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'scale-rm1000', 'name' => 'RM1000 kredit', 'price' => 1000, 'credits' => 100000, 'bonus_credits' => 10000, 'validity_days' => 0, 'is_active' => true, 'sort_order' => 30, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_credit_packages');
    }
};
