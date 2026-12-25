<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('soal', function (Blueprint $table) {
            $table->string('ref_soal_nlp', 100)->nullable()->unique();
            $table->uuid('nlp_generation_job_id')->nullable()->index();
            $table->json('metadata_nlp_json')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('soal', function (Blueprint $table) {
            $table->dropUnique(['ref_soal_nlp']);
            $table->dropIndex(['nlp_generation_job_id']);
            $table->dropColumn(['ref_soal_nlp', 'nlp_generation_job_id', 'metadata_nlp_json']);
        });
    }
};
