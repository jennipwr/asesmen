<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_pembelajaran', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('kunci_pertemuan_berikutnya')->default(true);
        });

        DB::table('pengaturan_pembelajaran')->insert([
            'id' => 1,
            'kunci_pertemuan_berikutnya' => true,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_pembelajaran');
    }
};
