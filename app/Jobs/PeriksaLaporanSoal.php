<?php

namespace App\Jobs;

use App\Models\LaporanSoal;
use App\Models\LogNlp;
use App\Services\NlpClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class PeriksaLaporanSoal implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $idLaporan) {}

    public function handle(NlpClient $nlp): void
    {
        if (! config('nlp.base_url')) {
            return;
        }

        $pemeriksaan = DB::transaction(function () {
            $laporan = LaporanSoal::whereKey($this->idLaporan)->lockForUpdate()->firstOrFail();
            if (! in_array($laporan->status_laporan, ['menunggu', 'gagal'], true)) {
                return null;
            }
            $laporan->update(['status_laporan' => 'diproses']);

            return $laporan->pemeriksaan()->create([
                'pemeriksaan_ke' => (int) $laporan->pemeriksaan()->max('pemeriksaan_ke') + 1,
                'status_pemeriksaan' => 'diproses',
            ]);
        });
        if (! $pemeriksaan) {
            return;
        }
        $log = LogNlp::create(['jenis_proses' => 'pemeriksaan_soal', 'referensi_tipe' => 'pemeriksaan',
            'referensi_id' => $pemeriksaan->getKey(), 'status_request' => 'diproses']);
        try {
            $laporan = $pemeriksaan->laporan;
            $hasil = $nlp->periksaLaporan($laporan);
            DB::transaction(function () use ($pemeriksaan, $laporan, $hasil, $log) {
                $pemeriksaan->update($hasil + ['status_pemeriksaan' => 'berhasil']);
                $laporan->update(['status_laporan' => 'selesai', 'waktu_selesai' => now()]);
                $laporan->pelapor->user->notifikasi()->create([
                    'id_laporan' => $laporan->getKey(), 'pesan' => 'Hasil pemeriksaan laporan soal #'.$laporan->getKey().' tersedia.',
                ]);
                $log->update(['status_request' => 'berhasil', 'model_nlp' => $hasil['model_ai'] ?? null, 'versi_prompt' => $hasil['versi_prompt'] ?? null]);
            });
        } catch (Throwable $e) {
            DB::transaction(function () use ($log, $pemeriksaan, $e) {
                $pesan = NlpClient::pesan($e);
                $pemeriksaan->update(['status_pemeriksaan' => 'gagal', 'pesan_error' => $pesan]);
                $pemeriksaan->laporan()->update(['status_laporan' => 'gagal']);
                $log->update(['status_request' => 'gagal', 'pesan_error' => $pesan]);
            });
        }
    }
}
