<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('job_bank_nlp', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('id_materi')->index();
            $t->json('payload');
            $t->string('status', 20);
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('job_bank_nlp'); }
};
