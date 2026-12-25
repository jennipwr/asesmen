<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('permintaan_stok_nlp', function (Blueprint $t) {
            $t->unsignedBigInteger('id_laporan')->primary();
            $t->unsignedBigInteger('id_materi')->index();
            $t->string('status', 24)->index();
            $t->uuid('job_id')->nullable();
            $t->text('catatan')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('permintaan_stok_nlp'); }
};
