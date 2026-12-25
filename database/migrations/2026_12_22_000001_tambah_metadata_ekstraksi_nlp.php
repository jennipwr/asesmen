<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materi', function (Blueprint $table) {
            $table->uuid('nlp_job_id')->nullable()->unique();
            $table->uuid('nlp_request_id')->nullable()->unique();
            $table->string('nlp_material_id', 100)->nullable();
            $table->char('source_sha256', 64)->nullable();
            $table->char('nlp_registry_version', 64)->nullable();
        });
        Schema::table('topik_materi', function (Blueprint $table) {
            $table->string('ref_topik_nlp', 100)->nullable();
            $table->json('kelayakan_bloom_json')->nullable();
            $table->unique(['id_materi', 'ref_topik_nlp'], 'uq_topik_ref_nlp');
        });
        Schema::table('chunk_materi', function (Blueprint $table) {
            $table->string('ref_chunk_nlp', 100)->nullable();
            $table->json('halaman_json')->nullable();
            $table->unique(['id_topik', 'ref_chunk_nlp'], 'uq_chunk_ref_nlp');
        });
    }

    public function down(): void
    {
        Schema::table('chunk_materi', function (Blueprint $table) {
            $table->dropUnique('uq_chunk_ref_nlp');
            $table->dropColumn(['ref_chunk_nlp', 'halaman_json']);
        });
        Schema::table('topik_materi', function (Blueprint $table) {
            $table->dropUnique('uq_topik_ref_nlp');
            $table->dropColumn(['ref_topik_nlp', 'kelayakan_bloom_json']);
        });
        Schema::table('materi', function (Blueprint $table) {
            $table->dropUnique(['nlp_job_id']);
            $table->dropUnique(['nlp_request_id']);
            $table->dropColumn(['nlp_job_id', 'nlp_request_id', 'nlp_material_id', 'source_sha256', 'nlp_registry_version']);
        });
    }
};
