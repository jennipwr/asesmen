<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_bank_nlp', function (Blueprint $table) {
            $table->uuid('id_job_induk')->nullable()->index();
            $table->unsignedTinyInteger('tambahan_ke')->default(0);
            $table->unsignedInteger('kurang_awal')->nullable();
            $table->timestamp('lanjut_otomatis_pada')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('job_bank_nlp', function (Blueprint $table) {
            $table->dropIndex(['id_job_induk']);
            $table->dropIndex(['lanjut_otomatis_pada']);
            $table->dropColumn([
                'id_job_induk',
                'tambahan_ke',
                'kurang_awal',
                'lanjut_otomatis_pada',
            ]);
        });
    }
};
