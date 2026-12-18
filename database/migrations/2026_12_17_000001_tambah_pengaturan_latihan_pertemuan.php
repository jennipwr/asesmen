<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertemuan', function (Blueprint $table) {
            $table->boolean('kunci_pertemuan_berikutnya')->default(true);
            $table->boolean('tampilkan_tinjauan_jawaban')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('pertemuan', function (Blueprint $table) {
            $table->dropColumn([
                'kunci_pertemuan_berikutnya',
                'tampilkan_tinjauan_jawaban',
            ]);
        });
    }
};
