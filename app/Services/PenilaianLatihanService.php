<?php

namespace App\Services;

use App\Models\ChunkMateri;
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
            $hasil = $this->simpanJawaban($percobaanAktif, $data, $selesai);

            if (! $selesai) {
                return;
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
    ): array {
        $daftarSoal = $percobaanAktif->soalPercobaan()
            ->with('jawaban')
            ->orderBy('nomor_urut')
            ->get();

        $hasil = [];

        // Simpan jawaban dan hitung jumlah benar, salah, serta soal batal.
        foreach ($daftarSoal as $soal) {
            $idSoal = $soal->getKey();
            $pilihan = $data['jawaban'][$idSoal]
                ?? $soal->jawaban?->jawaban_dipilih_snapshot;
            $keyakinan = $data['keyakinan'][$idSoal]
                ?? $soal->jawaban?->tingkat_keyakinan;
            $batal = $soal->status_penilaian === 'dibatalkan';

            if ($selesai && ! $batal && (! $pilihan || ! $keyakinan)) {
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

            if ($selesai && ! $batal) {
                $kunci = $soal->jawaban_benar_koreksi
                    ?? $soal->jawaban_benar_snapshot;
                $benar = $pilihan === $kunci;
            }

            if ($pilihan || $keyakinan) {
                $soal->jawaban()->updateOrCreate([], [
                    'id_opsi_dipilih' => $opsi['id_opsi'] ?? null,
                    'jawaban_dipilih_snapshot' => $pilihan,
                    'tingkat_keyakinan' => $keyakinan,
                    'is_benar' => $benar,
                ]);
            }

            $hasilTopik = $hasil[$soal->id_topik] ?? [
                'jumlah_soal' => 0,
                'jumlah_benar' => 0,
                'jumlah_salah' => 0,
                'jumlah_soal_dibatalkan' => 0,
            ];

            $hasilTopik['jumlah_soal']++;

            if ($batal) {
                $hasilTopik['jumlah_soal_dibatalkan']++;
            } elseif ($benar === true) {
                $hasilTopik['jumlah_benar']++;
            } elseif ($benar === false) {
                $hasilTopik['jumlah_salah']++;
            }

            $hasil[$soal->id_topik] = $hasilTopik;
        }

        return $hasil;
    }

    private function simpanHasilTopik(
        PercobaanAsesmen $percobaanAktif,
        array $hasil
    ): bool {
        // Hitung mastery setiap topik tanpa memasukkan soal yang dibatalkan.
        $tuntas = $hasil !== [];

        // Ambil chunk awal setiap topik sekaligus, bukan query per topik.
        $chunkAwal = ChunkMateri::whereIn('id_topik', array_keys($hasil))
            ->where('status_chunk', 'aktif')
            ->orderBy('nomor_chunk')
            ->get(['id_chunk', 'id_topik', 'nomor_chunk'])
            ->groupBy('id_topik');

        foreach ($hasil as $idTopik => $hasilTopik) {
            $dinilai = $hasilTopik['jumlah_benar'] + $hasilTopik['jumlah_salah'];
            $nilai = null;

            if ($dinilai) {
                $nilai = round(100 * $hasilTopik['jumlah_benar'] / $dinilai, 2);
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

            $percobaanAktif->hasilTopik()->create($hasilTopik + [
                'id_topik' => $idTopik,
                'persentase' => $nilai,
                'skor_kelemahan' => $nilai === null ? null : 100 - $nilai,
                'penjelasan_hasil' => $penjelasan,
            ]);

            if (! $lulus) {
                $chunk = $chunkAwal->get($idTopik)?->first();

                if ($chunk) {
                    $percobaanAktif->rekomendasi()->create([
                        'id_chunk' => $chunk->getKey(),
                        'alasan_rekomendasi' => 'Pelajari bagian ini untuk '
                            .'memperkuat topik yang belum tuntas.',
                    ]);
                }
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
        $jumlahBatal = array_sum(array_column($hasil, 'jumlah_soal_dibatalkan'));
        $jumlahDinilai = $jumlahBenar + $jumlahSalah;
        $nilaiAkhir = null;

        if ($jumlahDinilai) {
            $nilaiAkhir = round(100 * $jumlahBenar / $jumlahDinilai, 2);
        }

        $percobaanAktif->update([
            'waktu_selesai' => now(),
            'status_percobaan' => 'selesai',
            'status_hasil' => 'final',
            'jumlah_benar' => $jumlahBenar,
            'jumlah_salah' => $jumlahSalah,
            'jumlah_soal_dibatalkan' => $jumlahBatal,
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
