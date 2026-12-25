<?php

namespace App\Jobs;

use App\Models\PercobaanAsesmen;
use App\Services\NlpClient;
use App\Services\PenilaianLatihanService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

class NilaiUraian implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 3600;
    public int $uniqueFor = 14400;

    public function __construct(public int $id)
    {
        $this->onConnection('database')->onQueue('penilaian-uraian');
    }

    public function uniqueId(): string
    {
        return (string) $this->id;
    }

    // Job selalu menggunakan database meskipun QUEUE_CONNECTION=sync.
    public static function antrekan(int $id): void
    {
        try {
            if (! config('nlp.base_url')) {
                throw new RuntimeException('NLP_BASE_URL belum dikonfigurasi.');
            }

            if (config('queue.connections.database.retry_after') <= 3600) {
                throw new RuntimeException('DB_QUEUE_RETRY_AFTER harus lebih dari 3600 detik.');
            }

            self::dispatch($id);
        } catch (Throwable $e) {
            self::tandaiGagal($id, NlpClient::pesan($e));
            report($e);

            throw $e;
        }
    }

    public function handle(NlpClient $nlp, PenilaianLatihanService $penilaian): void
    {
        $percobaan = PercobaanAsesmen::findOrFail($this->id);

        if ($percobaan->status_percobaan !== 'selesai'
            || $percobaan->status_hasil !== 'belum_dinilai') {
            return;
        }

        $kesalahan = null;
        $bisaDiulang = false;

        $daftarSoal = $percobaan->soalPercobaan()
            ->where('tipe_soal_snapshot', 'uraian')
            ->with('jawaban')
            ->get();

        foreach ($daftarSoal as $soal) {
            $jawaban = $soal->jawaban;

            if (! $jawaban) {
                $kesalahan = new RuntimeException('Jawaban uraian nomor ' . $soal->nomor_urut . ' tidak ditemukan.');
                continue;
            }

            // Jawaban yang sudah final tidak dikirim ulang ke NLP.
            if ($jawaban->status_penilaian === 'final' && $jawaban->skor_normalisasi !== null) {
                continue;
            }

            $jawaban->update(['status_penilaian' => 'diproses']);

            try {
                $hasil = $nlp->nilaiUraian($soal, $jawaban);
                $jawaban->update($hasil + ['status_penilaian' => 'final']);
            } catch (Throwable $e) {
                $jawaban->update(['status_penilaian' => 'gagal']);
                $kesalahan = $e;
                $bisaDiulang = $bisaDiulang || NlpClient::dapatDiulang($e);
                report($e);
            }
        }

        $penilaian->finalisasi($this->id);

        if ($percobaan->fresh()->status_hasil === 'final') {
            return;
        }

        $kesalahan ??= new RuntimeException('Hasil belum lengkap sehingga nilai akhir belum dapat dihitung.');
        self::tandaiGagal($this->id, NlpClient::pesan($kesalahan));

        if ($bisaDiulang && $this->attempts() < $this->tries) {
            $this->release(60);

            return;
        }

        // Job tercatat di failed_jobs, bukan DONE dengan hasil yang belum final.
        $this->fail($kesalahan);
    }

    public static function tandaiGagal(int $id, string $pesan): void
    {
        $percobaan = PercobaanAsesmen::whereKey($id)
            ->where('status_hasil', 'belum_dinilai')
            ->first();

        if (! $percobaan) {
            return;
        }

        foreach ($percobaan->soalPercobaan()->where('tipe_soal_snapshot', 'uraian')->with('jawaban')->get() as $soal) {
            $jawaban = $soal->jawaban;
            if ($jawaban && ($jawaban->status_penilaian !== 'final' || $jawaban->skor_normalisasi === null)) {
                $jawaban->update(['status_penilaian' => 'gagal']);
            }
        }

        $percobaan->update(['ringkasan_hasil' => $pesan]);
    }

    public function failed(?Throwable $e): void
    {
        self::tandaiGagal(
            $this->id,
            $e ? NlpClient::pesan($e) : 'Job penilaian uraian terhenti.'
        );
    }
}
