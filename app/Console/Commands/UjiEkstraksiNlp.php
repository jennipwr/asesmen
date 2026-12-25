<?php

namespace App\Console\Commands;

use App\Models\Materi;
use App\Models\Pertemuan;
use App\Services\SimpanEkstraksiNlp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class UjiEkstraksiNlp extends Command
{
    protected $signature = 'nlp:uji-ekstraksi {job} {pdf}';
    protected $description = 'Uji penyimpanan hasil job selesai, seluruh perubahan database di-rollback';

    public function handle(SimpanEkstraksiNlp $service): int
    {
        $job = Http::baseUrl(config('nlp.base_url'))->timeout(config('nlp.timeout', 30))->get('/jobs/'.$this->argument('job'))->throw()->json();
        $data = $service->petakan($job);
        $pdf = $this->argument('pdf');
        if (!is_file($pdf) || hash_file('sha256', $pdf) !== $data['metadata']['source_sha256']) {
            throw new RuntimeException('PDF tidak sesuai dengan hasil ekstraksi.');
        }
        DB::beginTransaction();
        try {
            $materi = Materi::create($data['metadata'] + [
                'id_pertemuan' => Pertemuan::query()->firstOrFail()->getKey(),
                'judul_materi' => 'Uji integrasi NLP sementara', 'nama_file_asli' => basename($pdf),
                'path_file' => '', 'tipe_file' => 'pdf', 'status_materi' => 'draft', 'status_pemrosesan' => 'diproses',
            ]);
            $service->simpan($materi->getKey(), $job);
            $materi->refresh();
            $topics = $materi->topik()->withCount('chunks')->get();
            $this->table(['Topik', 'Chunk', 'C1-C6'], $topics->map(fn ($t) => [$t->nama_topik, $t->chunks_count, implode(', ', $t->kelayakan_bloom_json)])->all());
            if ($topics->count() !== count($data['topik']) || $topics->sum('chunks_count') !== $data['chunk_tersimpan'] || $materi->status_pemrosesan !== 'berhasil' || !$service->simpan($materi->getKey(), $job)['sudah_tersimpan']) {
                throw new RuntimeException('Uji penyimpanan atau idempotensi gagal.');
            }
            $this->info('Topik: '.$topics->count().'; chunk tersimpan: '.$topics->sum('chunks_count').'; chunk tanpa topik: '.$data['chunk_tanpa_topik']);
            $this->info('Uji penyimpanan dan pengulangan berhasil.');
        } finally {
            DB::rollBack();
            $this->info('Rollback selesai. Tidak ada materi uji yang dipertahankan.');
        }
        return self::SUCCESS;
    }
}
