<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kebutuhan_stok_latihan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_topik');
            $table->string('level', 2);
            $table->unsignedInteger('target');
            $table->timestamps();
            $table->primary(['id_topik', 'level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kebutuhan_stok_latihan');
    }
};
