<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jawaban_mahasiswa', function (Blueprint $table) {
            $table->mediumText('jawaban_teks')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Pertahankan data panjang agar rollback tidak memotong jawaban.
    }
};
