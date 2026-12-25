<?php

namespace App\Console\Commands;

use App\Jobs\NilaiUraian;
use App\Models\PercobaanAsesmen;
use Illuminate\Console\Command;

class UlangPenilaianUraian extends Command
{
    protected $signature = 'nlp:ulang-uraian {id : ID percobaan asesmen}';
    protected $description = 'Antrekan kembali penilaian uraian yang belum final';

    public function handle(): int
    {
        $p = PercobaanAsesmen::find($this->argument('id'));
        if (!$p || $p->status_percobaan !== 'selesai' || $p->status_hasil !== 'belum_dinilai'
            || !$p->soalPercobaan()->where('tipe_soal_snapshot', 'uraian')->exists()) {
            $this->error('Percobaan tidak memenuhi syarat penilaian ulang.');
            return self::FAILURE;
        }
        if (!config('nlp.base_url') || config('queue.connections.database.retry_after') <= 3600) {
            $this->error('Periksa NLP_BASE_URL dan DB_QUEUE_RETRY_AFTER (harus lebih dari 3600).');
            return self::FAILURE;
        }
        NilaiUraian::antrekan($p->getKey());
        $this->info('Permintaan antrean dikirim. Job aktif yang sama tidak diduplikasi oleh unique lock.');
        return self::SUCCESS;
    }
}
