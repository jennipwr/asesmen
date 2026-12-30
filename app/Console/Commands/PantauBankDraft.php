<?php

namespace App\Console\Commands;

use App\Models\Materi;
use App\Services\GenerasiStokNlp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Throwable;

class PantauBankDraft extends Command
{
    protected $signature = 'nlp:pantau-bank-draft';
    protected $description = 'Sinkronkan job bank draft yang sudah diajukan';

    public function handle(GenerasiStokNlp $generasi): int
    {
        $jobs = DB::table('job_bank_nlp')
            ->whereIn('status', ['baru', 'queued', 'processing', 'paused'])
            ->whereIn('id_materi', Materi::where('status_materi', 'draft')->select('id_materi'))
            ->orderBy('created_at')->get();

        foreach ($jobs as $job) {
            try {
                if ($job->status === 'baru') {
                    // Retry pengiriman ID yang sama, bukan membuat job baru.
                    if (Cache::add('draft-bank-submit:' . $job->id, true, 300)) {
                        $generasi->ajukan($job->id_materi, 2);
                    }
                    continue;
                }
                $hasil = $generasi->sinkron($job->id_materi, $job->id);
                if ($hasil['status'] === 'paused') {
                    $generasi->lanjutOtomatis($job->id_materi, $job->id, $hasil);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
        $tambahan = DB::table('job_bank_nlp')
            ->where('status', 'completed')
            ->whereNotNull('lanjut_otomatis_pada')
            ->where('lanjut_otomatis_pada', '<=', now())
            ->whereIn('id_materi', Materi::where('status_materi', 'draft')->select('id_materi'))
            ->orderBy('lanjut_otomatis_pada')
            ->get();

        foreach ($tambahan as $job) {
            try {
                // Job baru hanya berisi kekurangan yang dihitung kembali dari database.
                $generasi->ajukan($job->id_materi, 2, $job->id);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return self::SUCCESS;
    }
}
