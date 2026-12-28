<?php

namespace App\Console\Commands;

use App\Models\Materi;
use App\Services\PantauEkstraksiOtomatis;
use Illuminate\Console\Command;
use Throwable;

class PantauEkstraksiDraft extends Command
{
    protected $signature = 'nlp:pantau-ekstraksi-draft';
    protected $description = 'Pantau dan lanjutkan ekstraksi materi draft';

    public function handle(PantauEkstraksiOtomatis $service): int
    {
        $draft = Materi::query()
            ->where('status_materi', 'draft')
            ->where('status_pemrosesan', 'diproses')
            ->whereNotNull('nlp_request_id')
            ->whereDoesntHave('generasiBank');

        foreach ($draft->lazyById(100, 'id_materi') as $materi) {
            try {
                $service->pantau($materi->getKey());
            } catch (Throwable $error) {
                report($error);
            }
        }

        return self::SUCCESS;
    }
}
