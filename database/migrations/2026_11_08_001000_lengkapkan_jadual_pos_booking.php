<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lengkapkan jadual yang hanya wujud dalam migrasi modul (bukan dalam
 * `database/migrations/`).
 *
 * Konteks: projek mempunyai migrasi DUPLIKAT antara `database/migrations/`
 * dan `app/Modules/<Mod>/database/migrations/`. Untuk menyatukan sumber
 * kanonik ke `database/migrations/`, migrasi ini menambah jadual yang
 * tertinggal sebelum salinan modul dibuang.
 *
 *  - `bookings_appointments` (Booking) — versi modul lebih lengkap
 *
 * ⚠️ T-247: `cash_shifts` (POS) tidak lagi dicipta — modul POS AI Bijan dibuang
 * kerana B-POS yang memegang POS. Jadual lama di pelayan dibiarkan (0 baris).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings_appointments')) {
            Schema::create('bookings_appointments', function (Blueprint $t) {
                $t->id();
                $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $t->string('appointment_no', 60)->unique();

                if (Schema::hasTable('booking_services')) {
                    $t->foreignId('service_id')->nullable()->constrained('booking_services')->nullOnDelete();
                } else {
                    $t->unsignedBigInteger('service_id')->nullable();
                }

                if (Schema::hasTable('booking_service_providers')) {
                    $t->foreignId('provider_id')->nullable()->constrained('booking_service_providers')->nullOnDelete();
                } else {
                    $t->unsignedBigInteger('provider_id')->nullable();
                }

                if (Schema::hasTable('booking_slots')) {
                    $t->foreignId('slot_id')->nullable()->constrained('booking_slots')->nullOnDelete();
                } else {
                    $t->unsignedBigInteger('slot_id')->nullable();
                }

                $t->unsignedBigInteger('customer_id')->nullable();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('status', 30)->default('draft');
                $t->dateTime('start_time');
                $t->dateTime('end_time');
                $t->dateTime('actual_start_time')->nullable();
                $t->dateTime('actual_end_time')->nullable();
                $t->text('notes')->nullable();
                $t->text('internal_notes')->nullable();
                $t->boolean('reminder_sent')->default(false);
                $t->dateTime('reminder_sent_at')->nullable();
                $t->dateTime('cancelled_at')->nullable();
                $t->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
                $t->text('cancellation_reason')->nullable();
                $t->integer('rescheduled_from')->nullable();
                $t->timestamps();

                $t->index(['tenant_id', 'status']);
                $t->index(['provider_id', 'start_time']);
                $t->index(['customer_id', 'start_time']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings_appointments');
    }
};
