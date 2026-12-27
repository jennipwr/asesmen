<?php

namespace App\Console\Commands;

use App\Models\Materi;
use App\Models\Pertemuan;
use App\Services\EkstraksiNlp;
use App\Services\SimpanEkstraksiNlp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ImporEkstraksiNlp extends Command
{
    protected $signature = 'nlp:impor-ekstraksi {job} {pdf} {nomor} {judul}';
    protected $description = 'Impor job ekstraksi selesai sebagai materi draft permanen pada pertemuan kosong';

    public function handle(EkstraksiNlp $nlp, SimpanEkstraksiNlp $simpan): int
    {
        $job = $nlp->ambil($this->argument('job'));
        $data = $simpan->petakan($job);
        $pdf = $this->argument('pdf');
        $nomor = filter_var($this->argument('nomor'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>16]]);
        $judul = trim($this->argument('judul'));
        if (!$nomor || !$judul || mb_strlen($judul)>200 || !is_file($pdf) || hash_file('sha256', $pdf) !== $data['metadata']['source_sha256']) throw new RuntimeException('Nomor, judul, atau PDF tidak sesuai.');
        $disk = Storage::disk('local');
        $path = 'materi/'.Str::uuid().'.pdf';
        $file = fopen($pdf, 'rb');
        if (!$file) throw new RuntimeException('PDF tidak dapat dibuka.');
        try { if (!$disk->put($path, $file)) throw new RuntimeException('PDF gagal disimpan.'); }
        finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
        try {
            $m = DB::transaction(function () use ($nomor,$judul,$path,$pdf,$data,$job,$simpan) {
                $p = Pertemuan::where('status_pertemuan', '!=', 'archived')->firstOrCreate(['nomor_pertemuan'=>$nomor], ['judul_pertemuan'=>$judul,'status_pertemuan'=>'draft']);
                $p = Pertemuan::query()->lockForUpdate()->findOrFail($p->getKey());
                if ($p->status_pertemuan !== 'draft' || $p->materi()->exists() || Materi::where('nlp_job_id',$job['id'])->exists()) throw new RuntimeException('Pertemuan tidak kosong/draft atau job sudah digunakan.');
                $m = $p->materi()->create($data['metadata'] + ['judul_materi'=>$judul,'nama_file_asli'=>mb_substr(basename($pdf),0,255),'path_file'=>$path,'tipe_file'=>'pdf','status_materi'=>'draft','status_pemrosesan'=>'diproses']);
                $simpan->simpan($m->getKey(),$job);
                return $m->fresh();
            });
        } catch (Throwable $e) { $disk->delete($path); throw $e; }
        $this->info('Materi draft tersimpan permanen. ID: '.$m->getKey());
        $this->info('Topik: '.$m->topik()->count().'; chunk: '.$data['chunk_tersimpan']);
        return self::SUCCESS;
    }
}
