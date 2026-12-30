<?php

use App\Jobs\NilaiUraian;
use App\Jobs\PeriksaLaporanSoal;
use App\Models\LaporanSoal;
use App\Models\PercobaanAsesmen;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command(
    'laporan:antrekan {--ulangi-gagal} {--pulihkan}',
    function () {
        if (! config('nlp.base_url')) {
            $this->error('Konfigurasikan NLP_BASE_URL dan antrean asinkron terlebih dahulu.');
            return 1;
        }

        $status = $this->option('ulangi-gagal')
            ? ['menunggu', 'gagal']
            : ['menunggu'];

        $query = LaporanSoal::query()
            ->where(function ($query) use ($status) {
                $query->whereIn('status_laporan', $status);

                // Sertakan pemeriksaan yang sudah terhenti.
                if ($this->option('pulihkan')) {
                    $query->orWhere(function ($query) {
                        $query->where('status_laporan', 'diproses')
                            ->where(
                                'updated_at',
                                '<=',
                                now()->subSeconds(
                                    PeriksaLaporanSoal::BATAS_LOCK
                                )
                            );
                    });
                }
            });

        $jumlah = 0;

        foreach ($query->lazyById(100, 'id_laporan') as $laporan) {
            PeriksaLaporanSoal::antrekan($laporan->getKey());

            $jumlah++;
        }

        $this->info("$jumlah laporan ditambahkan ke antrean.");

        return 0;
    }
)->purpose('Antrekan dan pulihkan pemeriksaan laporan soal');


Artisan::command('uraian:antrekan', function () {
    if (! config('nlp.base_url')) {
        $this->error(
            'Konfigurasikan Flask dan antrean asinkron terlebih dahulu.'
        );

        return 1;
    }

    $percobaan = PercobaanAsesmen::where(
        'status_percobaan',
        'selesai'
    )
        ->where('status_hasil', 'belum_dinilai')
        ->whereHas('soalPercobaan', function ($query) {
            $query->where('tipe_soal_snapshot', 'uraian');
        });

    foreach ($percobaan->lazyById(100, 'id_percobaan') as $item) {
        NilaiUraian::antrekan($item->getKey());
    }

    $this->info('Percobaan tertunda ditambahkan ke antrean.');

    return 0;
});


Schedule::command('nlp:isi-stok-otomatis')
    ->everyMinute()
    ->withoutOverlapping(60);

Schedule::command('nlp:pantau-ekstraksi-draft')
    ->everyMinute()
    ->withoutOverlapping(10);

Schedule::command('nlp:pantau-bank-draft')
    ->everyMinute()
    ->withoutOverlapping(10);