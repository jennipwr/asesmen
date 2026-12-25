<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifikasi', function (Blueprint $table) {
            $table->unsignedBigInteger('id_laporan')->nullable()->change();
            $table->string('kunci_peristiwa', 191)->nullable();
            $table->unique(['id_user', 'kunci_peristiwa'], 'notifikasi_peristiwa_unique');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('notifikasi')->whereNull('id_laporan')->exists()) {
            throw new \RuntimeException('Rollback ditolak: masih ada notifikasi tanpa laporan.');
        }

        Schema::table('notifikasi', function (Blueprint $table) {
            $table->dropUnique('notifikasi_peristiwa_unique');
            $table->dropColumn('kunci_peristiwa');
            $table->unsignedBigInteger('id_laporan')->nullable(false)->change();
        });
    }
};
