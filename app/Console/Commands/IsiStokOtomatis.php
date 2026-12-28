<?php

namespace App\Console\Commands;

use App\Models\Materi;
use App\Services\GenerasiStokNlp;
use App\Services\NlpClient;
use App\Services\PeristiwaNotifikasi;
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
        $stok->selesaikanKebutuhan($materi, $stok->materi($materi, $this->faktor(), true));
        $jobs = DB::table('job_bank_nlp')->where('id_materi', $id);
        $aktif = (clone $jobs)->whereIn('status', ['baru', 'queued', 'processing', 'paused'])
            ->oldest('created_at')->first();

        // Selalu sinkronkan job yang sudah ada sebelum membuat pekerjaan baru.
        if ($aktif) {
            $this->catat($materi, 'queued', 'Job stok sedang berjalan.', $aktif->id);

            if ($aktif->status === 'baru' && $this->jumlahKurang($stok, $materi->fresh()) > 0) {
                $generasi->ajukan($id, $this->faktor());
                return;
            }

            // Status baru dapat berarti POST sebelumnya berhasil tetapi respons hilang.
            // Saat stok cukup, hanya polling; jangan kirim ulang permintaan generasi.

            try {
                $hasil = $generasi->sinkron($id, $aktif->id);
            } catch (RequestException $e) {
                if ($e->response->status() !== 404) {
                    throw $e;
                }

                if ($aktif->status === 'baru' && $this->jumlahKurang($stok, $materi->fresh()) === 0) {
                    $this->catat($materi, 'done', 'Stok terpenuhi; pengajuan job ditahan.', $aktif->id);
                    return;
                }

                // Job lokal menunjuk ke job Flask yang sudah tidak ada.
                (clone $jobs)->where('id', $aktif->id)->update(['status' => 'failed', 'updated_at' => now()]);
                $this->catat($materi, 'needs_attention', 'Job Flask tidak ditemukan.', $aktif->id);
                return;
            }
            // Error selain 404 diteruskan ke penanganan needs_attention.
            // Jangan menandai job yang mungkin masih hidup di Flask sebagai gagal.

            if ($hasil['status'] === 'paused') {
                // Sinkronisasi tidak menjalankan generasi. Periksa stok sebelum resume,
                // termasuk ketika operator menggunakan --ulangi.
                if ($this->jumlahKurang($stok, $materi->fresh()) === 0) {
                    $this->catat($materi, 'done', 'Stok terpenuhi; job tetap dijeda.', $aktif->id);
                    return;
                }

                if ($this->option('ulangi')) {
                    $generasi->lanjut($id, $aktif->id);
                    $this->catat($materi, 'queued', 'Job dilanjutkan.', $aktif->id);
                } elseif ($generasi->lanjutOtomatis($id, $aktif->id, $hasil)) {
                    $this->catat($materi, 'queued', 'Job dilanjutkan otomatis.', $aktif->id);
                } elseif ($hasil['retry']['automatic'] ?? false) {
                    $this->catat($materi, 'queued', 'Menunggu percobaan ulang otomatis.', $aktif->id);
                } else {
                    $this->catat($materi, 'needs_attention', 'Job memerlukan perhatian admin.', $aktif->id);
                }

                return;
            }

            if (! in_array($hasil['status'], ['completed', 'failed'], true)) {
                return;
            }
        }

        $materi = $materi->fresh();
        $hasilStok = $stok->materi($materi, $this->faktor(), true);
        $stok->selesaikanKebutuhan($materi, $hasilStok);
        $kurang = array_sum(array_column($hasilStok, 'kurang'));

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

        if ($status === 'needs_attention') {
            app(PeristiwaNotifikasi::class)->stokPerluPerhatian($materi->getKey(), $job);
        }
    }
}
