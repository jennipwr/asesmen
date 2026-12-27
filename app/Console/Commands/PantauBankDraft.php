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
                if ($hasil['status'] === 'paused'
                    && ($hasil['error']['code'] ?? null) === 'api_paused'
                    && ($hasil['attempts'] ?? 0) < 3
                    && \Illuminate\Support\Carbon::parse($job->updated_at)->lte(now()->subMinutes(5))
                    && Cache::add('draft-bank-resume:' . $job->id, true, 300)) {
                    $generasi->lanjut($job->id_materi, $job->id);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
        return self::SUCCESS;
    }
}
