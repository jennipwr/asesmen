<?php

namespace App\Console\Commands;

use App\Services\EkstraksiNlp;
use Illuminate\Console\Command;

class KelolaEkstraksiNlp extends Command
{
    protected $signature = 'nlp:ekstraksi {materi} {aksi : ajukan, sinkron, atau lanjut}';
    protected $description = 'Kelola antrean ekstraksi Flask untuk materi draft';

    public function handle(EkstraksiNlp $nlp): int
    {
        $id = (int) $this->argument('materi');
        switch ($this->argument('aksi')) {
            case 'ajukan': $this->info('Job: '.$nlp->ajukan($id)); break;
            case 'sinkron': $this->info('Status: '.$nlp->sinkron($id)); break;
            case 'lanjut': $nlp->lanjut($id); $this->info('Job dilanjutkan.'); break;
            default: $this->error('Aksi tidak valid.'); return self::FAILURE;
        }
        return self::SUCCESS;
    }
}
