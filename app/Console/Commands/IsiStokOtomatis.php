<?php

namespace App\Console\Commands;

use App\Models\Materi;
use App\Services\GenerasiStokNlp;
use App\Services\NlpClient;
use App\Services\StokBankNlp;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class IsiStokOtomatis extends Command
{
    protected $signature = 'nlp:isi-stok-otomatis {--cek} {--materi=} {--ulangi}';
    protected $description = 'Periksa dan isi kekurangan bank soal materi published';

    public function handle(GenerasiStokNlp $generasi, StokBankNlp $stok): int
    {
        $idMateri = $this->option('materi');

        if ($idMateri !== null && (! ctype_digit((string) $idMateri) || (int) $idMateri < 1)) {
            $this->error('ID materi tidak valid.');
            return self::FAILURE;
        }

        if ($this->option('ulangi') && $idMateri === null) {
            $this->error('Gunakan --materi untuk mengulangi stok secara terarah.');
            return self::FAILURE;
        }

        $materi = Materi::where('status_materi', 'published')
            ->whereNotNull('nlp_job_id')
            ->whereNotNull('nlp_registry_version')
            ->where('status_pemrosesan', 'berhasil')
            ->whereHas('pertemuan', fn ($query) => $query->where('status_pertemuan', 'published'))
            ->when($idMateri !== null, fn ($query) => $query->whereKey($idMateri));

        if ($this->option('cek')) {
            $daftar = DB::table('permintaan_stok_nlp')
                ->when($idMateri !== null, fn ($query) => $query->where('id_materi', $idMateri))
                ->get(['id_materi', 'id_laporan', 'status', 'job_id', 'catatan']);

            $this->table(['Materi', 'Laporan', 'Status', 'Job', 'Catatan'], $daftar->map(fn ($row) => (array) $row)->all());

            foreach ($materi->get() as $item) {
                try {
                    $kurang = $this->jumlahKurang($stok, $item);
                    $this->line("Materi {$item->getKey()}: defisit {$kurang} soal.");
                } catch (Throwable $e) {
                    $this->warn(NlpClient::pesan($e));
                }
            }

            return self::SUCCESS;
        }

        if (! config('nlp.base_url')) {
            $this->warn('NLP_BASE_URL belum dikonfigurasi.');
            return self::FAILURE;
        }

        $lock = Cache::lock('probisa-isi-stok-otomatis', 3600);

        if (! $lock->get()) {
            return self::SUCCESS;
        }

        try {
            foreach ($materi->lazyById(50, 'id_materi') as $item) {
                try {
                    $this->proses($item, $generasi, $stok);
                } catch (Throwable $e) {
                    report($e);
                    $pesan = NlpClient::pesan($e);
                    $this->catat($item, 'needs_attention', $pesan);
                    $this->warn("Materi {$item->getKey()}: {$pesan}");
                }
            }
        } finally {
            $lock->release();
        }

        return self::SUCCESS;
    }

    private function faktor(): int
    {
        return (int) config('nlp.auto_stock_factor', 2);
    }

    private function jumlahKurang(StokBankNlp $stok, Materi $materi): int
    {
        return array_sum(array_column($stok->materi($materi, $this->faktor(), true), 'kurang'));
    }

    private function proses(Materi $materi, GenerasiStokNlp $generasi, StokBankNlp $stok): void
    {
        $id = $materi->getKey();
        $jobs = DB::table('job_bank_nlp')->where('id_materi', $id);
        $aktif = (clone $jobs)->whereIn('status', ['baru', 'queued', 'processing', 'paused'])
            ->oldest('created_at')->first();

        // Selalu sinkronkan job yang sudah ada sebelum membuat pekerjaan baru.
        if ($aktif) {
            $this->catat($materi, 'queued', 'Job stok sedang berjalan.', $aktif->id);

            if ($aktif->status === 'baru') {
                $generasi->ajukan($id, $this->faktor());
                return;
            }

            try {
                $hasil = $generasi->sinkron($id, $aktif->id);
            } catch (RequestException $e) {
                if ($e->response->status() !== 404) {
                    throw $e;
                }

                // Job lokal menunjuk ke job Flask yang sudah tidak ada.
                (clone $jobs)->where('id', $aktif->id)->update(['status' => 'failed', 'updated_at' => now()]);
                $this->catat($materi, 'needs_attention', 'Job Flask tidak ditemukan.', $aktif->id);
                return;
            } catch (\RuntimeException $e) {
                if (get_class($e) !== \RuntimeException::class) {
                    throw $e;
                }

                (clone $jobs)->where('id', $aktif->id)
                    ->whereIn('status', ['queued', 'processing', 'paused'])
                    ->update(['status' => 'failed', 'updated_at' => now()]);
                $this->catat($materi, 'needs_attention', NlpClient::pesan($e), $aktif->id);
                report($e);
                return;
            }

            if ($hasil['status'] === 'paused') {
                $kode = $hasil['error']['code'] ?? null;
                $jedaCukup = \Illuminate\Support\Carbon::parse($aktif->updated_at)->lte(now()->subMinutes(5));
                $ulang = $this->option('ulangi')
                    || ($kode === 'api_paused' && ($hasil['attempts'] ?? 0) < 3 && $jedaCukup);

                if ($ulang) {
                    $generasi->lanjut($id, $aktif->id);
                    $this->catat($materi, 'queued', 'Job dilanjutkan.', $aktif->id);
                } else {
                    $this->catat($materi, 'needs_attention', 'Job dijeda: ' . ($kode ?? 'periksa NLP'), $aktif->id);
                }

                return;
            }

            if (! in_array($hasil['status'], ['completed', 'failed'], true)) {
                return;
            }
        }

        $kurang = $this->jumlahKurang($stok, $materi->fresh());

        if ($kurang === 0) {
            $this->catat($materi, 'done', 'Target stok telah terpenuhi.', $aktif?->id);
            return;
        }

        // Batasi pengulangan agar shortfall atau error NLP tidak menghabiskan token.
        // Maksimal 3 job baru per materi dalam 24 jam, dengan jeda 15 menit.
        $terakhir = (clone $jobs)->latest('created_at')->first();
        $jumlahHariIni = (clone $jobs)->where('created_at', '>=', now()->subDay())->count();
        $istirahat = $terakhir && \Illuminate\Support\Carbon::parse($terakhir->updated_at)->gt(now()->subMinutes(15));

        if (! $this->option('ulangi') && ($jumlahHariIni >= 3 || $istirahat)) {
            $pesan = $jumlahHariIni >= 3
                ? "Defisit {$kurang}; batas generasi 24 jam tercapai."
                : "Defisit {$kurang}; menunggu jeda generasi otomatis.";

            $this->catat($materi, 'needs_attention', $pesan, $terakhir?->id);
            $this->line("Materi {$id}: {$pesan}");
            return;
        }

        $uuid = $generasi->ajukan($id, $this->faktor());
        $this->catat($materi, $uuid ? 'queued' : 'done', $uuid ? "Generasi {$kurang} soal diajukan." : 'Stok terpenuhi.', $uuid);
        $this->line("Materi {$id}: job stok " . ($uuid ?? 'tidak diperlukan'));
    }

    private function catat(Materi $materi, string $status, string $pesan, ?string $job = null): void
    {
        $data = [
            'status' => $status,
            'catatan' => $pesan,
            'updated_at' => now(),
        ];

        if ($job !== null) {
            $data['job_id'] = $job;
        }

        DB::table('permintaan_stok_nlp')
            ->where('id_materi', $materi->getKey())
            ->whereIn('status', ['pending', 'queued', 'needs_attention'])
            ->update($data);
    }
}
