<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * VideoStudio AI — tandakan asal projek (`skill` render vs `ai` teks-ke-video).
 *
 * Dijaga dengan `Schema::hasColumn` supaya pangkalan data yang sudah ada
 * (termasuk salinan dev) tidak rosak jika migrasi dijalankan dua kali.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('video_projects') && ! Schema::hasColumn('video_projects', 'source')) {
            Schema::table('video_projects', function (Blueprint $table) {
                $table->string('source', 20)->default('skill')->after('skill');
                $table->index(['tenant_id', 'source']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('video_projects') && Schema::hasColumn('video_projects', 'source')) {
            Schema::table('video_projects', function (Blueprint $table) {
                $table->dropIndex(['tenant_id', 'source']);
                $table->dropColumn('source');
            });
        }
    }
};
