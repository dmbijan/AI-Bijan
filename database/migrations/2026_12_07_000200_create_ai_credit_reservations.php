<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-248: reserve-then-settle untuk kredit AI.
 *
 * Permintaan AI menahan (hold) anggaran kredit sebelum provider dipanggil,
 * kemudian `settle` dengan jumlah sebenar atau `release` apabila panggilan
 * gagal. Tanpa ini dua permintaan serentak boleh membelanjakan baki yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_credit_reservations')) {
            Schema::create('ai_credit_reservations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
                $table->string('reference', 64)->unique();
                $table->decimal('amount', 15, 2);
                $table->decimal('settled_amount', 15, 2)->nullable();
                $table->string('status', 20)->default('held')->index(); // held|settled|released
                $table->string('description', 255)->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_credit_reservations');
    }
};
