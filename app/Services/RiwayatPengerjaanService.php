<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\PercobaanAsesmen;

class RiwayatPengerjaanService
{
    public function __construct(private AksesPertemuanService $akses)
    {
    }

    public function perMahasiswa(Mahasiswa $mahasiswa): array
    {
        $riwayat = $mahasiswa->percobaan()
            ->with(['pertemuan', 'hasilTopik', 'sumber.hasilTopik'])
            ->orderBy('percobaan_ke')->get();

        // Gunakan aturan akses yang sama seperti halaman mahasiswa.
        $kartu = $this->akses->kartuPertemuan($mahasiswa);
        $jumlahPertemuan = $kartu->count();
        $jumlahTuntas = $kartu->where('tuntas', true)->count();
        $perPertemuan = $riwayat->groupBy('id_pertemuan');
        $terbit = $kartu->map(fn ($item) => $item['pertemuan']->getKey());

        // Pertemuan tidak terbit tetap muncul jika sudah memiliki riwayat.
        foreach ($perPertemuan as $id => $items) {
            if ($terbit->contains($id)) {
                continue;
            }

            $pertemuan = $items->first()->pertemuan;
            if ($pertemuan) {
                $kartu->push([
                    'pertemuan' => $pertemuan,
                    'nomor' => $pertemuan->nomor_pertemuan,
                    'status' => 'tidak_terbit',
                    'tuntas' => false,
                ]);
            }
        }

        $daftar = $kartu->sortBy('nomor')->map(function ($item) use ($perPertemuan) {
            $percobaan = $perPertemuan->get($item['pertemuan']->getKey(), collect());
            $terakhir = $percobaan->where('status_percobaan', 'selesai')->last();

            $item['percobaan'] = $percobaan->map(fn ($p) => $this->ringkasanPercobaan($p));
            $item['terakhir'] = $terakhir;
            $item['selesai'] = $percobaan->where('status_percobaan', 'selesai')->count();

            // Gunakan hasil final terbaru dan KKM snapshot, seperti halaman mahasiswa.
            $final = $percobaan->where('status_percobaan', 'selesai')
                ->where('status_hasil', 'final')->last();
            $topik = \App\Models\TopikMateri::whereHas('materi', function ($query) use ($item) {
                $query->where('id_pertemuan', $item['pertemuan']->getKey());
                if ($item['pertemuan']->status_pertemuan === 'published') {
                    $query->where('status_materi', 'published');
                }
            })->pluck('id_topik');

            $item['total_topik'] = $topik->count();
            $item['topik_tuntas'] = $final?->hasilTopik->filter(fn ($hasil) =>
                $topik->contains($hasil->id_topik)
                && $final->batas_penguasaan_snapshot !== null
                && $hasil->persentase !== null
                && $hasil->persentase >= $final->batas_penguasaan_snapshot
            )->count() ?? 0;

            // Waktu latihan bukan log kunjungan halaman materi.
            $item['aktivitas_terakhir'] = $percobaan->flatMap(fn ($p) => [
                $p->waktu_mulai,
                $p->waktu_selesai,
            ])->filter()->sortByDesc(fn ($waktu) => $waktu->timestamp)->first();


            return $item;
        });

        // Satu hasil terakhir per pertemuan terbit; sementara tidak masuk rata-rata.
        $nilaiTerakhir = $daftar->where('pertemuan.status_pertemuan', 'published')
            ->pluck('terakhir')->filter()
            ->where('status_hasil', 'final')->whereNotNull('nilai_akhir');

        $statistik = [
            'tuntas' => $jumlahTuntas,
            'pertemuan' => $jumlahPertemuan,
            'selesai' => $riwayat->where('status_percobaan', 'selesai')->count(),
            'rata_rata' => $nilaiTerakhir->avg('nilai_akhir'),
            'jumlah_nilai' => $nilaiTerakhir->count(),
        ];

        return compact('daftar', 'statistik');
    }

    public function ringkasanPercobaan(PercobaanAsesmen $percobaan): array
    {
        $jenis = $percobaan->jenis_latihan ?? $percobaan->tipe_percobaan;
        $sumber = $percobaan->sumber;

        // Kompatibilitas dengan percobaan lama yang bertipe adaptif.
        if ($jenis === 'adaptif' && $sumber && $sumber->hasilTopik->isNotEmpty()) {
            $jenis = $sumber->hasilTopik->contains(
                fn ($h) => $h->persentase === null || $h->persentase < $sumber->batas_penguasaan_snapshot
            ) ? 'remedial' : 'penguatan';

            if ($jenis === 'penguatan') {
                $soal = $sumber->soalPercobaan()->with('jawaban')->get();

                if ($soal->isNotEmpty() && $soal->every(fn ($item) =>
                    $item->jawaban?->skor_normalisasi === 1.0
                    && ($item->tipe_soal_snapshot === 'uraian' || $item->jawaban->tingkat_keyakinan === 3)
                )) {
                    $jenis = 'mandiri';
                }
            }
        }

        $total = $percobaan->hasilTopik->count();
        $kkm = $percobaan->batas_penguasaan_snapshot;
        $tuntas = $percobaan->hasilTopik->filter(
            fn ($h) => $kkm !== null && $h->persentase !== null && $h->persentase >= $kkm
        )->count();

        $selesai = $percobaan->status_percobaan === 'selesai';
        $status = match (true) {
            $percobaan->status_percobaan === 'dikerjakan' => ['Berjalan', 'biru'],
            ! $selesai => ['Dibatalkan', 'muted'],
            $percobaan->status_hasil !== 'final' => ['Sementara', 'warning'],
            ! $total || $kkm === null => ['Belum dinilai', 'muted'],
            $tuntas === $total => ['Tuntas', 'success'],
            $percobaan->hasilTopik->whereNotNull('persentase')->isEmpty() => ['Belum dinilai', 'muted'],
            default => ['Belum tuntas', 'warning'],
        };

        return [
            'percobaan' => $percobaan,
            'jenis' => match ($jenis) {
                'awal' => 'Latihan awal',
                'remedial' => 'Remedial',
                'penguatan' => 'Penguatan',
                'mandiri' => 'Mandiri',
                default => 'Adaptif',
            },
            'selesai' => $selesai,
            'topik_tuntas' => $tuntas,
            'total_topik' => $total,
            'status' => $status[0],
            'warna' => $status[1],
        ];
    }

    public function analisisHasil(PercobaanAsesmen $percobaan): array
    {
        $ringkasan = $this->ringkasanPercobaan($percobaan);
        $labelKeyakinan = [1 => 'Tidak yakin', 2 => 'Cukup yakin', 3 => 'Yakin'];
        $poinBenar = [1 => 1, 2 => 2, 3 => 3];
        $poinSalah = [1 => 0, 2 => -2, 3 => -6];
        $keyakinan = [];
        $jawaban = [];
        $cbmTopik = [];
        $kurangYakin = [];
        $skorCbm = null;

        foreach ($labelKeyakinan as $level => $label) {
            $keyakinan[$level] = ['label' => $label, 'benar' => 0, 'salah' => 0];
        }

        foreach ($percobaan->soalPercobaan as $soal) {
            $batal = false; // Kompatibilitas tampilan riwayat lama.
            $dipilih = $soal->jawaban?->jawaban_dipilih_snapshot;
            $kunci = $soal->jawaban_benar_snapshot;
            $level = $soal->jawaban?->tingkat_keyakinan;
            $benar = $dipilih !== null && $kunci !== null ? $dipilih === $kunci : null;
            $poin = null;

            // CBM dihitung dengan aturan yang sama seperti hasil mahasiswa.
            if ($benar !== null && isset($labelKeyakinan[$level])) {
                $poin = $benar ? $poinBenar[$level] : $poinSalah[$level];
                $keyakinan[$level][$benar ? 'benar' : 'salah']++;
                $skorCbm = ($skorCbm ?? 0) + $poin;
                $cbmTopik[$soal->id_topik] = ($cbmTopik[$soal->id_topik] ?? 0) + $poin;

                if ($level < 3) {
                    $kurangYakin[$soal->id_topik] = true;
                }
            }

            $jawaban[$soal->getKey()] = compact('batal', 'dipilih', 'kunci', 'level', 'benar', 'poin');
        }

        $kkm = $percobaan->batas_penguasaan_snapshot;
        $topik = $percobaan->hasilTopik->map(function ($hasil) use ($kkm, $cbmTopik, $kurangYakin) {
            $nilai = $hasil->persentase;
            $keterangan = match (true) {
                $nilai === null || $kkm === null => ['Belum dinilai', 'muted'],
                $nilai < $kkm => ['Perlu pendalaman', 'warning'],
                isset($kurangYakin[$hasil->id_topik]) => ['Perlu penguatan keyakinan', 'biru'],
                $nilai < 100 => ['Bisa diperkuat', 'biru'],
                default => ['Tuntas', 'success'],
            };

            return [
                'hasil' => $hasil,
                'cbm' => $cbmTopik[$hasil->id_topik] ?? null,
                'keterangan' => $keterangan[0],
                'warna' => $keterangan[1],
            ];
        });

        $sasaran = collect();
        $tindakLanjut = null;
        if ($percobaan->status_hasil !== 'final') {
            $tindakLanjut = 'Menunggu hasil final';
        } elseif ($kkm !== null && $topik->isNotEmpty()) {
            $sasaran = $topik->filter(fn ($item) => $item['hasil']->persentase === null
                || $item['hasil']->persentase < $kkm);

            if ($sasaran->isNotEmpty()) {
                $tindakLanjut = 'Remedial';
            } else {
                $sasaran = $topik->filter(fn ($item) => $item['warna'] === 'biru');
                $tindakLanjut = $sasaran->isNotEmpty() ? 'Penguatan' : 'Seluruh topik tuntas';
            }
        }

        return compact(
            'ringkasan', 'labelKeyakinan', 'keyakinan', 'jawaban', 'skorCbm',
            'topik', 'tindakLanjut', 'sasaran'
        );
    }
}
