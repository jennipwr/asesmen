<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('percobaan_asesmen', function (Blueprint $table) {
            $table->unsignedBigInteger('durasi_aktif_detik')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('percobaan_asesmen', function (Blueprint $table) {
            $table->dropColumn('durasi_aktif_detik');
        });
    }
};
