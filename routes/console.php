<?php

use App\Jobs\PeriksaLaporanSoal;
use App\Models\LaporanSoal;
use Illuminate\Support\Facades\Artisan;

Artisan::command('laporan:antrekan {--ulangi-gagal}', function () {
    if (! config('nlp.base_url') || config('queue.default') === 'sync') {
        $this->error('Konfigurasikan NLP_BASE_URL dan antrean asinkron terlebih dahulu.');

        return 1;
    }
    $status = $this->option('ulangi-gagal') ? ['menunggu', 'gagal'] : ['menunggu'];
    $jumlah = 0;
    foreach (LaporanSoal::whereIn('status_laporan', $status)->lazyById(100, 'id_laporan') as $laporan) {
        PeriksaLaporanSoal::dispatch($laporan->getKey());
        $jumlah++;
    }
    $this->info("$jumlah laporan ditambahkan ke antrean.");

    return 0;
})->purpose('Antrekan laporan yang belum diproses oleh Flask');
