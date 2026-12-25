<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('percobaan_asesmen', function (Blueprint $table) {
            // Enum lama 'awal/adaptif' tidak diubah agar riwayat kompatibel.
            $table->string('jenis_latihan', 15)->nullable()->index();
            $table->boolean('baseline_baru')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('percobaan_asesmen', function (Blueprint $table) {
            $table->dropIndex(['jenis_latihan']);
            $table->dropColumn(['jenis_latihan', 'baseline_baru']);
        });
    }
};
