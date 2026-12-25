<?php

namespace App\Jobs;

use App\Models\LaporanSoal;
use App\Models\LogNlp;
use App\Models\Soal;
use App\Services\NlpClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use RuntimeException;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Throwable;

class PeriksaLaporanSoal implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 180;
    public const DURASI_ANTREAN = 7200;

    public const BATAS_LOCK = 300;

    public function __construct(
        public int $idLaporan,
        public ?string $pemilikLock = null
    )
    {
        $this->onConnection('database')
            ->onQueue('pemeriksaan-soal');
    }

    private static function kunciAntrean(int $id): string
    {
        return 'probisa:pemeriksaan-antrean:' . $id;
    }

    public static function antrekan(int $id): bool
    {
        $lock = Cache::lock(self::kunciAntrean($id), self::DURASI_ANTREAN);

        if (! $lock->get()) {
            return false;
        }

        try {
            $dikirim = DB::transaction(function () use ($id, $lock) {
                $laporan = LaporanSoal::whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $terhenti = $laporan->status_laporan === 'diproses'
                    && $laporan->updated_at->lte(now()->subSeconds(self::BATAS_LOCK));

                if (! in_array($laporan->status_laporan, ['menunggu', 'gagal'], true)
                    && ! $terhenti) {
                    return false;
                }

                if (! config('nlp.base_url')) {
                    throw new RuntimeException('NLP_BASE_URL belum dikonfigurasi.');
                }

                if ($terhenti) {
                    self::tandaiGagal($laporan, 'Pemeriksaan sebelumnya terhenti sebelum selesai.');
                }

                // Push langsung agar hasil pengajuan tidak hilang diam-diam.
                Queue::connection('database')->push(
                    new self($id, $lock->owner()),
                    '',
                    'pemeriksaan-soal'
                );

                $laporan->update([
                    'status_laporan' => 'menunggu',
                    'waktu_selesai' => null,
                ]);

                return true;
            });

            if (! $dikirim) {
                $lock->release();
            }

            return $dikirim;
        } catch (Throwable $e) {
            try {
                DB::transaction(function () use ($id, $e) {
                    $laporan = LaporanSoal::whereKey($id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (in_array($laporan->status_laporan, ['menunggu', 'gagal'], true)) {
                        self::tandaiGagal($laporan, NlpClient::pesan($e));
                    }
                });
            } finally {
                $lock->release();
            }

            report($e);
            throw $e;
        }
    }

    private function lepasKunciAntrean(): void
    {
        if ($this->pemilikLock !== null) {
            Cache::restoreLock(
                self::kunciAntrean($this->idLaporan),
                $this->pemilikLock
            )->release();
        }
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('pemeriksaan-soal:' . $this->idLaporan))
                ->dontRelease()
                ->expireAfter(self::BATAS_LOCK),
        ];
    }

    public function handle(NlpClient $nlp): void
    {
        $pemeriksaan = null;
        $log = null;
        $ulangOtomatis = false;

        if ($this->pemilikLock !== null && ! Cache::restoreLock(
            self::kunciAntrean($this->idLaporan),
            $this->pemilikLock
        )->isOwnedByCurrentProcess()) {
            return;
        }

        try {
            // Siapkan pemeriksaan dan log dalam satu transaksi.
            $data = DB::transaction(function () {
                $laporan = LaporanSoal::whereKey($this->idLaporan)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($laporan->status_laporan === 'diproses') {
                    if (
                        $laporan->updated_at->gt(
                            now()->subSeconds(self::BATAS_LOCK)
                        )
                    ) {
                        return null;
                    }

                    self::tandaiGagal(
                        $laporan,
                        'Pemeriksaan sebelumnya terhenti sebelum selesai.'
                    );
                }

                if (
                    ! in_array(
                        $laporan->status_laporan,
                        ['menunggu', 'gagal'],
                        true
                    )
                ) {
                    return null;
                }

                $laporan->update([
                    'status_laporan' => 'diproses',
                    'waktu_selesai' => null,
                ]);

                $pemeriksaan = $laporan->pemeriksaan()->create([
                    'pemeriksaan_ke' => (int) $laporan->pemeriksaan()
                        ->max('pemeriksaan_ke') + 1,
                    'status_pemeriksaan' => 'diproses',
                ]);

                $log = LogNlp::create([
                    'jenis_proses' => 'pemeriksaan_soal',
                    'referensi_tipe' => 'pemeriksaan',
                    'referensi_id' => $pemeriksaan->getKey(),
                    'status_request' => 'diproses',
                ]);

                return [
                    'pemeriksaan' => $pemeriksaan,
                    'log' => $log,
                ];
            });

            if ($data === null) {
                return;
            }

            $pemeriksaan = $data['pemeriksaan'];
            $log = $data['log'];

            // Pemeriksaan NLP dilakukan di luar transaksi database.
            $laporan = $pemeriksaan->laporan;
            $hasil = $nlp->periksaLaporan($laporan);

            DB::transaction(function () use (
                $pemeriksaan,
                $laporan,
                $hasil,
                $log
            ) {
                $laporan = LaporanSoal::whereKey($laporan->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $pemeriksaan->refresh();

                // Abaikan hasil pemeriksaan yang sudah tidak berlaku.
                if (
                    $laporan->status_laporan !== 'diproses'
                    || $pemeriksaan->status_pemeriksaan !== 'diproses'
                ) {
                    return;
                }

                $pemeriksaan->update(array_merge($hasil, [
                    'status_pemeriksaan' => 'berhasil',
                    'pesan_error' => null,
                ]));

                $snapshot = $laporan->soalPercobaan;

                $soal = Soal::whereKey($snapshot->id_soal)
                    ->lockForUpdate()
                    ->firstOrFail();

                $rekomendasi = $hasil['rekomendasi_ai'];

                $versiSama = (int) $soal->versi
                    === (int) $snapshot->versi_soal_snapshot;

                $keputusan = null;

                // Soal yang dinilai layak dapat dipertahankan otomatis.
                if ($versiSama && $rekomendasi === 'keep') {
                    $keputusan = 'keep';
                }

                if ($keputusan !== null) {
                    $pemeriksaan->update([
                        'keputusan_akhir' => $keputusan,
                        'sumber_keputusan' => 'sistem',
                        'alasan_keputusan' => $hasil['hasil_pemeriksaan'],
                        'diputuskan_pada' => now(),
                        'diterapkan_pada' => now(),
                    ]);
                }

                $laporan->update([
                    'status_laporan' => $keputusan === null
                        ? 'menunggu_admin'
                        : 'selesai',
                    'waktu_selesai' => $keputusan === null
                        ? null
                        : now(),
                ]);

                $laporan->pelapor->user->notifikasi()->create([
                    'id_laporan' => $laporan->getKey(),
                    'pesan' => 'Hasil pemeriksaan laporan soal #'
                        . $laporan->getKey()
                        . ' tersedia.',
                ]);

                $log->update([
                    'status_request' => 'berhasil',
                    'model_nlp' => $hasil['model_ai'] ?? null,
                    'versi_prompt' => $hasil['versi_prompt'] ?? null,
                    'pesan_error' => null,
                ]);
            });
        } catch (Throwable $e) {
            if ($pemeriksaan === null) {
                $this->fail($e);
                return;
            }

            DB::transaction(function () use ($pemeriksaan, $e) {
                $laporan = LaporanSoal::whereKey($this->idLaporan)
                    ->lockForUpdate()
                    ->firstOrFail();

                $pemeriksaan->refresh();

                if (
                    $laporan->status_laporan === 'diproses'
                    && $pemeriksaan->status_pemeriksaan === 'diproses'
                ) {
                    self::tandaiGagal(
                        $laporan,
                        NlpClient::pesan($e)
                    );
                }
            });

            if (
                $this->attempts() < $this->tries
                && NlpClient::dapatDiulang($e)
            ) {
                $this->release(60);
                $ulangOtomatis = true;

                return;
            }

            $this->fail($e);
        } finally {
            if (! $ulangOtomatis) {
                $this->lepasKunciAntrean();
            }
        }
    }

    public static function tandaiGagal(
        LaporanSoal $laporan,
        string $pesan
    ): void {
        $pemeriksaan = $laporan->pemeriksaan()
            ->where('status_pemeriksaan', 'diproses')
            ->lockForUpdate()
            ->get();

        // Kegagalan sebelum HTTP (misalnya antrean atau konfigurasi) juga tercatat.
        if ($pemeriksaan->isEmpty()) {
            $item = $laporan->pemeriksaan()->create([
                'pemeriksaan_ke' => (int) $laporan->pemeriksaan()->max('pemeriksaan_ke') + 1,
                'status_pemeriksaan' => 'gagal',
                'pesan_error' => $pesan,
            ]);

            LogNlp::create([
                'jenis_proses' => 'pemeriksaan_soal',
                'referensi_tipe' => 'pemeriksaan',
                'referensi_id' => $item->getKey(),
                'status_request' => 'gagal',
                'pesan_error' => $pesan,
            ]);
        }

        foreach ($pemeriksaan as $item) {
            $item->update([
                'status_pemeriksaan' => 'gagal',
                'pesan_error' => $pesan,
            ]);

            LogNlp::where('jenis_proses', 'pemeriksaan_soal')
                ->where('referensi_tipe', 'pemeriksaan')
                ->where('referensi_id', $item->getKey())
                ->where('status_request', 'diproses')
                ->update([
                    'status_request' => 'gagal',
                    'pesan_error' => $pesan,
                ]);
        }

        $laporan->update([
            'status_laporan' => 'gagal',
            'waktu_selesai' => null,
        ]);
    }

    public function failed(?Throwable $e): void
    {
        try {
            if ($this->pemilikLock !== null && ! Cache::restoreLock(
                self::kunciAntrean($this->idLaporan),
                $this->pemilikLock
            )->isOwnedByCurrentProcess()) {
                return;
            }

            DB::transaction(function () use ($e) {
                $laporan = LaporanSoal::whereKey($this->idLaporan)
                    ->lockForUpdate()
                    ->first();

                if (! $laporan || ! in_array(
                    $laporan->status_laporan,
                    ['menunggu', 'diproses'],
                    true
                )) {
                    return;
                }

                self::tandaiGagal(
                    $laporan,
                    $e ? NlpClient::pesan($e) : 'Job pemeriksaan gagal.'
                );
            });
        } finally {
            $this->lepasKunciAntrean();
        }
    }
}
