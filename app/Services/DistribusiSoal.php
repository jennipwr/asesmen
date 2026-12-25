<?php

namespace App\Services;

use InvalidArgumentException;

class DistribusiSoal
{
    public function skorCBM(bool $benar, int $keyakinan): int
    {
        if ($keyakinan < 1 || $keyakinan > 3) {
            throw new InvalidArgumentException('Keyakinan harus bernilai 1 sampai 3.');
        }

        if ($benar) {
            return $keyakinan;
        }

        return match ($keyakinan) {
            3 => -6,
            2 => -2,
            1 => 0,
        };
    }

    // Digunakan untuk satu topik atau satu tingkat Bloom.
    // Skor uraian sudah dinormalisasi ke 0–1 saat penilaian.
    public function ringkasanTopik(array $jawaban, array $uraian = []): array
    {
        $jumlahPG = count($jawaban);
        $jumlahUraian = count($uraian);
        $jumlahSoal = $jumlahPG + $jumlahUraian;
        $jumlahBenar = 0;
        $totalCBM = 0;
        $totalKebutuhanCBM = 0;
        $jumlahBermasalah = 0;
        $totalSkorUraian = 0;
        $totalKebutuhanUraian = 0;
        $uraianKurang = 0;

        foreach ($jawaban as $item) {
            if ($item['benar']) {
                $jumlahBenar++;
            }

            $skorCBM = $this->skorCBM($item['benar'], $item['keyakinan']);
            $kebutuhan = 3 - $skorCBM;

            $totalCBM += $skorCBM;
            $totalKebutuhanCBM += $kebutuhan;

            if ($kebutuhan > 0) {
                $jumlahBermasalah++;
            }
        }

        foreach ($uraian as $skor) {
            if (! is_numeric($skor) || ! is_finite((float) $skor) || $skor < 0 || $skor > 1) {
                throw new InvalidArgumentException('Skor uraian harus berada pada rentang 0–1.');
            }

            $totalSkorUraian += $skor;
            $totalKebutuhanUraian += 1 - $skor;

            if ($skor < 1) {
                $uraianKurang++;
            }
        }

        // Mastery = rata-rata skor jawaban (0–1) dalam persen.
        $mastery = $jumlahSoal > 0
            ? round(100 * ($jumlahBenar + $totalSkorUraian) / $jumlahSoal, 2)
            : null;

        // Penguatan: PG = D/9, uraian = 1 - skor normalisasi.
        // P = jumlah kebutuhan yang dinormalisasi / jumlah seluruh soal.
        $totalKebutuhan = ($totalKebutuhanCBM / 9) + $totalKebutuhanUraian;
        $prioritasPenguatan = $jumlahSoal > 0
            ? $totalKebutuhan / $jumlahSoal
            : null;

        return [
            'mastery' => $mastery,
            'uraian_kurang' => $uraianKurang,
            'jumlah_salah' => $jumlahPG - $jumlahBenar + $uraianKurang,
            'jumlah_bermasalah' => $jumlahBermasalah,
            'jumlah_bermasalah_total' => $jumlahBermasalah + $uraianKurang,
            'skor_cbm' => $totalCBM,
            // Pertahankan statistik CBM asli untuk kompatibilitas.
            'prioritas_cbm' => $jumlahPG > 0 ? $totalKebutuhanCBM / $jumlahPG : null,
            'prioritas_penguatan' => $prioritasPenguatan,
        ];
    }

    public function jenisLatihan(array $blueprint, array $profil, float $kkm): string
    {
        $butuhPenguatan = false;

        foreach ($blueprint as $idTopik => $jumlah) {
            $hasil = $profil[$idTopik] ?? $this->ringkasanTopik([]);

            if ($hasil['mastery'] === null || $hasil['mastery'] < $kkm) {
                return 'remedial';
            }

            if ($hasil['prioritas_penguatan'] > 0) {
                $butuhPenguatan = true;
            }
        }

        return $butuhPenguatan ? 'penguatan' : 'mandiri';
    }

    // Kuota dasar berasal dari percobaan awal.
    // Minimum dan maksimum ditentukan dari alokasi Bloom yang benar-benar layak.
    public function rencana(
        array $blueprint,
        array $profil,
        float $kkm,
        array $minimum = [],
        array $maksimum = []
    ): array {
        if (empty($blueprint)) {
            throw new InvalidArgumentException('Blueprint latihan belum tersedia.');
        }

        foreach ($blueprint as $jumlah) {
            if (! is_int($jumlah) || $jumlah < 1) {
                throw new InvalidArgumentException('Kuota setiap topik harus positif.');
            }
        }

        $jenis = $this->jenisLatihan($blueprint, $profil, $kkm);
        $donor = [];
        $bobot = [];
        $batas = [];
        $prioritas = [];
        $topikLulus = [];

        foreach ($blueprint as $idTopik => $jumlah) {
            $hasil = $profil[$idTopik] ?? $this->ringkasanTopik([]);
            $mastery = $hasil['mastery'];

            if ($jenis === 'remedial') {
                if ($mastery === null) {
                    continue;
                }

                if ($mastery >= $kkm) {
                    $topikLulus[$idTopik] = $mastery;
                    continue;
                }

                // W = 100 - mastery; batas = jumlah jawaban belum sempurna.
                $bobot[$idTopik] = 100 - $mastery;
                $batas[$idTopik] = $hasil['jumlah_salah'];
            } elseif ($jenis === 'penguatan') {
                $prioritas[$idTopik] = $hasil['prioritas_penguatan'];
                $batas[$idTopik] = $hasil['jumlah_bermasalah_total'];
            }
        }

        // Kapasitas tambahan juga dibatasi stok dan kelayakan Bloom.
        foreach ($batas as $idTopik => $jumlah) {
            if (isset($maksimum[$idTopik])) {
                $batas[$idTopik] = min(
                    $jumlah,
                    max(0, $maksimum[$idTopik] - $blueprint[$idTopik])
                );
            }
        }

        if ($jenis === 'remedial') {
            ksort($topikLulus, SORT_NATURAL);
            arsort($topikLulus, SORT_NUMERIC);
            $donor = array_keys($topikLulus);
        } elseif ($jenis === 'penguatan') {
            ksort($prioritas, SORT_NATURAL);
            asort($prioritas, SORT_NUMERIC);

            foreach ($prioritas as $idTopik => $nilai) {
                if ($nilai == 0) {
                    $donor[] = $idTopik;
                } elseif ($batas[$idTopik] > 0) {
                    $bobot[$idTopik] = $nilai;
                }
            }

            // STA: jika semua prioritas positif, gunakan donor relatif.
            if (empty($donor)) {
                $bobot = [];
                $urutan = array_keys($prioritas);
                $kiri = 0;
                $kanan = count($urutan) - 1;

                while ($kiri < $kanan) {
                    $idDonor = $urutan[$kiri];
                    $idPenerima = $urutan[$kanan];

                    if ($prioritas[$idDonor] >= $prioritas[$idPenerima] - 1e-10) {
                        break;
                    }

                    if ($blueprint[$idDonor] <= ($minimum[$idDonor] ?? 1)) {
                        $kiri++;
                        continue;
                    }

                    if ($batas[$idPenerima] <= 0) {
                        $kanan--;
                        continue;
                    }

                    $donor[] = $idDonor;
                    $bobot[$idPenerima] = $prioritas[$idPenerima];
                    $kiri++;
                    $kanan--;
                }
            }
        }

        $kuota = $this->redistribusi($blueprint, $donor, $bobot, $batas, $minimum);

        return [
            'jenis' => $jenis,
            'kuota' => $kuota,
        ];
    }

    private function redistribusi(
        array $blueprint,
        array $donor,
        array $bobot,
        array $batas,
        array $minimum
    ): array {
        $donorLayak = [];

        foreach ($donor as $idTopik) {
            if ($blueprint[$idTopik] > ($minimum[$idTopik] ?? 1)) {
                $donorLayak[] = $idTopik;
            }
        }

        // Setiap donor menyumbang maksimal satu soal.
        $tambahan = $this->alokasiTambahan(count($donorLayak), $bobot, $batas);
        $slotTerpakai = array_sum($tambahan);
        $kuota = $blueprint;

        foreach ($tambahan as $idTopik => $jumlah) {
            $kuota[$idTopik] += $jumlah;
        }

        // Donasi yang tidak dapat dialokasikan tetap berada pada donor.
        for ($i = 0; $i < $slotTerpakai; $i++) {
            $kuota[$donorLayak[$i]]--;
        }

        return $kuota;
    }

    // Largest Remainder yang sama untuk topik maupun Bloom.
    // PemecahSeri opsional menggunakan kebutuhan CBM pada remedial PG.
    public function alokasiTambahan(
        int $slot,
        array $bobot,
        array $batas,
        array $pemecahSeri = []
    ): array {
        $tambahan = array_fill_keys(array_keys($bobot), 0);

        foreach ($bobot as $id => $nilai) {
            if ($nilai <= 0 || ($batas[$id] ?? 0) <= 0) {
                unset($bobot[$id]);
            }
        }

        $slot = min(max(0, $slot), array_sum(array_intersect_key($batas, $bobot)));

        while ($slot > 0 && ! empty($bobot)) {
            $totalBobot = array_sum($bobot);
            $ideal = [];
            $penuh = [];

            foreach ($bobot as $id => $nilai) {
                $ideal[$id] = $slot * $nilai / $totalBobot;

                if ($ideal[$id] >= $batas[$id]) {
                    $penuh[] = $id;
                }
            }

            // Penuhi penerima yang mencapai batas, lalu hitung ulang sisa slot.
            if (! empty($penuh)) {
                foreach ($penuh as $id) {
                    $tambahan[$id] = $batas[$id];
                    $slot -= $batas[$id];
                    unset($bobot[$id]);
                }

                continue;
            }

            $pecahan = [];

            foreach ($ideal as $id => $nilai) {
                $jumlahBulat = (int) floor($nilai);
                $tambahan[$id] = $jumlahBulat;
                $slot -= $jumlahBulat;
                $pecahan[$id] = $nilai - $jumlahBulat;
            }

            $urutan = array_keys($pecahan);
            usort($urutan, function ($a, $b) use ($pecahan, $pemecahSeri) {
                if (abs($pecahan[$a] - $pecahan[$b]) > 1e-10) {
                    return $pecahan[$b] <=> $pecahan[$a];
                }

                if (isset($pemecahSeri[$a], $pemecahSeri[$b])) {
                    $banding = $pemecahSeri[$b] <=> $pemecahSeri[$a];

                    if ($banding !== 0) {
                        return $banding;
                    }
                }

                return strnatcmp((string) $a, (string) $b);
            });

            foreach ($urutan as $id) {
                if ($slot === 0) {
                    break;
                }

                if ($tambahan[$id] < $batas[$id]) {
                    $tambahan[$id]++;
                    $slot--;
                }
            }

            break;
        }

        return $tambahan;
    }
}
