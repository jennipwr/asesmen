<?php

namespace App\Services;

use App\Models\ChunkMateri;
use App\Jobs\NilaiUraian;
use App\Models\Mahasiswa;
use App\Models\PercobaanAsesmen;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenilaianLatihanService
{
    public function __construct(private AksesPertemuanService $akses)
    {
    }

    public function prosesJawaban(
        Mahasiswa $mahasiswa,
        PercobaanAsesmen $percobaan,
        array $data
    ): void {
        DB::transaction(function () use ($mahasiswa, $percobaan, $data) {
            Mahasiswa::whereKey($mahasiswa->nrp)
                ->lockForUpdate()
                ->firstOrFail();

            $percobaanAktif = PercobaanAsesmen::whereKey($percobaan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($percobaanAktif->nrp_mahasiswa === $mahasiswa->nrp, 404);
            abort_unless($percobaanAktif->status_percobaan === 'dikerjakan', 409);

            $selesai = $data['aksi'] === 'selesai';
            $this->simpanJawaban($percobaanAktif, $data, $selesai);

            if (! $selesai) {
                return;
            }

            if ($percobaanAktif->soalPercobaan()->where('tipe_soal_snapshot', 'uraian')->exists()) {
                $percobaanAktif->update([
                    'waktu_selesai' => now(),
                    'status_percobaan' => 'selesai',
                    'status_hasil' => 'belum_dinilai',
                ]);
                DB::afterCommit(function () use ($percobaanAktif) {
                    try {
                        NilaiUraian::antrekan($percobaanAktif->getKey());
                    } catch (\Throwable $e) {
                        // Jawaban sudah tersimpan. Admin bisa mengantrekan ulang.
                    }
                });
                return;
            }

            $hasil = $this->ringkasan($percobaanAktif);
            if ($hasil === []) {
                throw ValidationException::withMessages([
                    'jawaban' => 'Nilai belum dapat dihitung karena data soal atau jawaban tidak lengkap.',
                ]);
            }

            $tuntas = $this->simpanHasilTopik($percobaanAktif, $hasil);
            $this->simpanHasilAkhir($percobaanAktif, $hasil, $tuntas);
            $this->perbaruiProgres($mahasiswa, $percobaanAktif, $tuntas);
        }, 3);
    }

    private function simpanJawaban(
        PercobaanAsesmen $percobaanAktif,
        array $data,
        bool $selesai
    ): void {
        $daftarSoal = $percobaanAktif->soalPercobaan()
            ->with('jawaban')
            ->orderBy('nomor_urut')
            ->get();

        if ($selesai && $daftarSoal->isEmpty()) {
            throw ValidationException::withMessages([
                'jawaban' => 'Paket latihan tidak memiliki soal.',
            ]);
        }

        // Simpan jawaban mahasiswa; ringkasan dihitung saat finalisasi.
        foreach ($daftarSoal as $soal) {
            if ($soal->tipe_soal_snapshot === 'uraian') {
                $teks = array_key_exists($soal->getKey(), $data['jawaban_teks'] ?? [])
                    ? $data['jawaban_teks'][$soal->getKey()]
                    : $soal->jawaban?->jawaban_teks;
                if ($selesai && trim((string) $teks) === '') {
                    throw ValidationException::withMessages([
                        'jawaban_teks' => 'Lengkapi jawaban uraian nomor '.$soal->nomor_urut.'.',
                    ]);
                }
                $soal->jawaban()->updateOrCreate([], [
                    'jawaban_teks' => $teks,
                    'id_opsi_dipilih' => null,
                    'jawaban_dipilih_snapshot' => null,
                    'tingkat_keyakinan' => null,
                    'is_benar' => null,
                    'skor_normalisasi' => null,
                    'status_penilaian' => 'menunggu',
                ]);
                continue;
            }
            $idSoal = $soal->getKey();
            $pilihan = $data['jawaban'][$idSoal]
                ?? $soal->jawaban?->jawaban_dipilih_snapshot;
            $keyakinan = $data['keyakinan'][$idSoal]
                ?? $soal->jawaban?->tingkat_keyakinan;

            if ($selesai && (! $pilihan || ! $keyakinan)) {
                throw ValidationException::withMessages([
                    'jawaban' => 'Lengkapi jawaban dan tingkat keyakinan soal nomor '
                        .$soal->nomor_urut.'.',
                ]);
            }

            $opsi = collect($soal->opsi_snapshot)
                ->firstWhere('label_opsi', $pilihan);

            if ($pilihan && ! $opsi) {
                throw ValidationException::withMessages([
                    'jawaban' => 'Pilihan soal nomor '
                        .$soal->nomor_urut.' tidak tersedia.',
                ]);
            }

            $benar = null;

            if ($selesai) {
                $kunci = $soal->jawaban_benar_snapshot;
                $label = collect($soal->opsi_snapshot)->pluck('label_opsi');

                if (! is_string($kunci) || ! $label->containsStrict($kunci)
                    || ! in_array((int) $keyakinan, [1, 2, 3], true)) {
                    throw ValidationException::withMessages([
                        'jawaban' => 'Kunci atau tingkat keyakinan soal nomor ' . $soal->nomor_urut . ' tidak valid.',
                    ]);
                }

                $benar = $pilihan === $kunci;
            }

            if ($pilihan || $keyakinan) {
                $soal->jawaban()->updateOrCreate([], [
                    'id_opsi_dipilih' => $opsi['id_opsi'] ?? null,
                    'jawaban_dipilih_snapshot' => $pilihan,
                    'tingkat_keyakinan' => $keyakinan,
                    'is_benar' => $benar,
                    'skor_normalisasi' => $benar === null ? null : (int) $benar,
                    'status_penilaian' => $selesai ? 'final' : 'menunggu',
                ]);
            }

        }
    }

    public function finalisasi(int $id): void
    {
        DB::transaction(function () use ($id) {
            $awal = PercobaanAsesmen::findOrFail($id);
            $mahasiswa = Mahasiswa::whereKey($awal->nrp_mahasiswa)->lockForUpdate()->firstOrFail();
            $percobaan = PercobaanAsesmen::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($percobaan->status_percobaan !== 'selesai' || $percobaan->status_hasil !== 'belum_dinilai') {
                return;
            }
            $hasil = $this->ringkasan($percobaan);
            if (!$hasil) {
                return;
            }
            $tuntas = $this->simpanHasilTopik($percobaan, $hasil);
            $this->simpanHasilAkhir($percobaan, $hasil, $tuntas);
            $this->perbaruiProgres($mahasiswa, $percobaan, $tuntas);
        }, 3);
    }

    private function ringkasan(PercobaanAsesmen $percobaan): array
    {
        $hasil = [];
        foreach ($percobaan->soalPercobaan()->with('jawaban')->get() as $soal) {
            $j = $soal->jawaban;
            if (! $j || ! $j->skorFinalValid()) {
                return [];
            }

            if ($soal->tipe_soal_snapshot === 'pilihan_ganda') {
                $label = collect($soal->opsi_snapshot)->pluck('label_opsi');
                $pilihan = $j->jawaban_dipilih_snapshot;
                $kunci = $soal->jawaban_benar_snapshot;
                $benar = $pilihan === $kunci;

                if (! is_string($pilihan) || ! is_string($kunci)
                    || ! $label->containsStrict($pilihan) || ! $label->containsStrict($kunci)
                    || ! in_array($j->tingkat_keyakinan, [1, 2, 3], true)
                    || $j->is_benar !== $benar
                    || $j->skor_normalisasi !== (float) $benar) {
                    return [];
                }
            } elseif ($soal->tipe_soal_snapshot !== 'uraian') {
                return [];
            }
            $id = $soal->id_topik;
            $hasil[$id] ??= ['jumlah_soal' => 0, 'jumlah_benar' => 0, 'jumlah_salah' => 0, 'total_skor' => 0];
            $hasil[$id]['jumlah_soal']++;
            $hasil[$id]['total_skor'] += $j->skor_normalisasi;
            if ($soal->tipe_soal_snapshot !== 'uraian') {
                $hasil[$id][$j->is_benar ? 'jumlah_benar' : 'jumlah_salah']++;
            }
        }
        return $hasil;
    }

    private function simpanHasilTopik(
        PercobaanAsesmen $percobaanAktif,
        array $hasil
    ): bool {
        // Hitung mastery setiap topik.
        $tuntas = $hasil !== [];

        // Ambil chunk awal setiap topik sekaligus, bukan query per topik.
        $chunkAwal = ChunkMateri::whereIn('id_topik', array_keys($hasil))
            ->where('status_chunk', 'aktif')
            ->orderBy('nomor_chunk')
            ->get(['id_chunk', 'id_topik', 'nomor_chunk'])
            ->groupBy('id_topik');

        foreach ($hasil as $idTopik => $hasilTopik) {
            $dinilai = $hasilTopik['jumlah_soal'];
            $nilai = null;

            if ($dinilai) {
                $nilai = round(100 * $hasilTopik['total_skor'] / $dinilai, 2);
            }

            $lulus = $nilai !== null
                && $nilai >= $percobaanAktif->batas_penguasaan_snapshot;
            $tuntas = $tuntas && $lulus;

            if ($nilai === null) {
                $penjelasan = 'Tidak ada soal yang dinilai.';
            } elseif ($lulus) {
                $penjelasan = 'Batas penguasaan tercapai.';
            } else {
                $penjelasan = 'Topik perlu dipelajari kembali.';
            }

            unset($hasilTopik['total_skor']);
            $percobaanAktif->hasilTopik()->create($hasilTopik + [
                'id_topik' => $idTopik,
                'persentase' => $nilai,
                'skor_kelemahan' => $nilai === null ? null : 100 - $nilai,
                'penjelasan_hasil' => $penjelasan,
            ]);

        }

        // Rekomendasi berdasarkan sumber soal salah, ragu, atau uraian parsial.
        $daftarSoal = $percobaanAktif->soalPercobaan()->with('jawaban')->get();

        foreach ($daftarSoal as $soal) {
            $jawaban = $soal->jawaban;
            if (! $jawaban) {
                continue;
            }

            $butuhPenguatan = $soal->tipe_soal_snapshot === 'uraian'
                ? $jawaban->skor_normalisasi < 1
                : (! $jawaban->is_benar || $jawaban->tingkat_keyakinan < 3);

            if (! $butuhPenguatan) {
                continue;
            }

            $chunks = $chunkAwal->get($soal->id_topik, collect());
            $idChunk = $soal->metadata_soal_snapshot['id_chunk'] ?? null;
            $chunk = $chunks->firstWhere('id_chunk', $idChunk) ?? $chunks->first();

            if ($chunk) {
                $percobaanAktif->rekomendasi()->firstOrCreate([
                    'id_chunk' => $chunk->getKey(),
                ], [
                    'alasan_rekomendasi' => 'Pelajari bagian terkait jawaban salah, kurang yakin, atau uraian yang belum sempurna.',
                ]);
            }
        }

        return $tuntas;
    }

    private function simpanHasilAkhir(
        PercobaanAsesmen $percobaanAktif,
        array $hasil,
        bool $tuntas
    ): void {
        // Simpan hasil akhir percobaan.
        $jumlahBenar = array_sum(array_column($hasil, 'jumlah_benar'));
        $jumlahSalah = array_sum(array_column($hasil, 'jumlah_salah'));
        $jumlahDinilai = array_sum(array_column($hasil, 'jumlah_soal'));
        $nilaiAkhir = null;

        if ($jumlahDinilai) {
            $nilaiAkhir = round(100 * array_sum(array_column($hasil, 'total_skor')) / $jumlahDinilai, 2);
        }

        $percobaanAktif->update([
            'waktu_selesai' => $percobaanAktif->waktu_selesai ?? now(),
            'status_percobaan' => 'selesai',
            'status_hasil' => 'final',
            'jumlah_benar' => $jumlahBenar,
            'jumlah_salah' => $jumlahSalah,
            'nilai_akhir' => $nilaiAkhir,
            'ringkasan_hasil' => $tuntas
                ? 'Seluruh topik tuntas.'
                : 'Ada topik yang perlu diperkuat.',
        ]);
    }

    private function perbaruiProgres(
        Mahasiswa $mahasiswa,
        PercobaanAsesmen $percobaanAktif,
        bool $tuntas
    ): void {
        // Perbarui progres sesuai aturan akses yang sudah ada.
        $progres = $mahasiswa->progres()->firstOrNew([
            'id_pertemuan' => $percobaanAktif->id_pertemuan,
        ]);

        if ($progres->status_penguasaan !== 'tuntas' || $tuntas) {
            $progres->fill([
                'id_percobaan_sumber' => $percobaanAktif->getKey(),
                'akses_dibuka_pada' => $progres->akses_dibuka_pada ?? now(),
                'status_penguasaan' => $tuntas ? 'tuntas' : 'belum_tuntas',
                'perlu_remedial' => ! $tuntas,
            ])->save();
        }

        if ($progres->status_penguasaan === 'tuntas' && ! $tuntas) {
            // Ketuntasan historis menjaga akses; rekomendasi mengikuti hasil terbaru.
            $progres->update(['perlu_remedial' => true]);
        }

        if ($tuntas) {
            $lanjutan = $this->akses->pertemuanBerikutnya(
                $percobaanAktif->pertemuan
            );

            if ($lanjutan) {
                $mahasiswa->progres()->firstOrCreate(
                    ['id_pertemuan' => $lanjutan->getKey()],
                    ['akses_dibuka_pada' => now()]
                );
            }
        }
    }
}
