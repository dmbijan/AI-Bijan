<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration baseline dijana automatik oleh `php artisan schema:baseline`.
 *
 * ⚠️ DRAF UNTUK SEMAKAN MANUSIA. JANGAN jalankan pada DB live.
 *
 * Jadual yang disertakan: 0 baharu, 0 ditambah.
 * Jadual yang diliputi migration sedia ada: 488.
 * Lajur/indeks/FK dijana: 0/0/0.
 * Nilai lalai lajur TIDAK dijana — semak sendiri sebelum migrate:fresh.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tiada drift: semua jadual dalam DB sumber sudah diliputi migration sedia ada.
    }

    public function down(): void
    {
        // Tiada jadual baharu — tiada apa untuk digugurkan.
    }
};
