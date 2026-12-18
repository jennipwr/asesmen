<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generasi_bank_materi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_materi')->unique()->constrained('materi', 'id_materi');
            $table->string('status', 20);
            $table->unsignedTinyInteger('minimum_per_topik');
            $table->unsignedTinyInteger('kuota_per_topik');
            $table->unsignedTinyInteger('kkm');
            $table->dateTime('mulai_pada');
            $table->dateTime('jadwal_pada');
            $table->dateTime('selesai_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generasi_bank_materi');
    }
};
