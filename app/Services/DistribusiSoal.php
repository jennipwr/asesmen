<?php

namespace App\Services;

use InvalidArgumentException;

class DistribusiSoal
{
    // Aturan pembobotan awal, dapat dikalibrasi setelah evaluasi penelitian.
    public function bobot(float $persentase, int $jumlah, int $salahYakin, int $benarRagu): float
    {
        return round(1 + (100 - $persentase) / 25 + 2 * $salahYakin / max(1, $jumlah)
            + $benarRagu / max(1, $jumlah), 3);
    }

    // Hamilton/largest remainder bertahap, minimal satu per topik, dibatasi stok.
    public function alokasi(int $total, array $bobot, array $stok): array
    {
        if (! $bobot || $total < count($bobot)) {
            throw new InvalidArgumentException('Jumlah soal harus cukup untuk mencakup semua topik.');
        }
        $hasil = array_fill_keys(array_keys($bobot), 1);
        foreach ($bobot as $id => $w) {
            if ($w <= 0 || ($stok[$id] ?? 0) < 1) {
                throw new InvalidArgumentException('Setiap topik harus memiliki bobot positif dan soal valid.');
            }
        }
        if (array_sum(array_intersect_key($stok, $bobot)) < $total) {
            throw new InvalidArgumentException('Bank soal belum cukup. Tambahkan soal valid sebelum memulai asesmen.');
        }
        $sisa = $total - count($hasil);
        while ($sisa > 0) {
            $aktif = array_filter($bobot, fn ($w, $id) => $hasil[$id] < $stok[$id], ARRAY_FILTER_USE_BOTH);
            $jumlahBobot = array_sum($aktif);
            $pecahan = [];
            $awalSisa = $sisa;
            foreach ($aktif as $id => $w) {
                $ideal = $awalSisa * $w / $jumlahBobot;
                $tambahan = min((int) floor($ideal), $stok[$id] - $hasil[$id]);
                $hasil[$id] += $tambahan;
                $sisa -= $tambahan;
                $pecahan[$id] = $ideal - floor($ideal);
            }
            arsort($pecahan, SORT_NUMERIC);
            foreach ($pecahan as $id => $fraction) {
                if ($sisa > 0 && $hasil[$id] < $stok[$id]) {
                    $hasil[$id]++;
                    $sisa--;
                }
            }
        }

        return $hasil;
    }

    public function tingkat(float $nilai): string
    {
        return match (true) {
            $nilai >= 85 => 'sangat_baik', $nilai >= 70 => 'baik',
            $nilai >= 50 => 'cukup', default => 'lemah',
        };
    }
}
