<?php

namespace App\Services;

use InvalidArgumentException;

class BlueprintBloomNlp
{
    private const LEVEL = ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'];

    public function jumlahMinimum(int $topik): int
    {
        if ($topik < 3) {
            throw new InvalidArgumentException('Minimal tiga topik pembelajaran.');
        }

        return max(6, (int) ceil(20 / $topik));
    }

    public function rekomendasi(array $kapasitas, int $jumlah): array
    {
        $this->periksaKapasitas($kapasitas, $jumlah);
        $kuota = array_fill_keys(self::LEVEL, 0);

        $kelompok = [
            array_slice(self::LEVEL, 0, 4),
            ['C5', 'C6'],
        ];

        foreach ($kelompok as $i => $level) {
            $target = $i === 0 ? $jumlah - 2 : 2;

            foreach ($level as $c) {
                $kuota[$c] = min(1, $kapasitas[$c]);
            }

            while (array_sum(array_intersect_key($kuota, array_flip($level))) < $target) {
                $tersedia = array_values(
                    array_filter($level, fn ($c) => $kuota[$c] < $kapasitas[$c])
                );

                if (! $tersedia) {
                    $jenis = $i === 0 ? 'pilihan ganda' : 'uraian';
                    throw new InvalidArgumentException(
                        "Kapasitas {$jenis} tidak mencukupi. Perlu tinjauan admin."
                    );
                }

                $kuota[$tersedia[random_int(0, count($tersedia) - 1)]]++;
            }
        }

        return $kuota;
    }

    public function validasi(array $kuota, array $kapasitas, int $jumlah): bool
    {
        $this->periksaKapasitas($kapasitas, $jumlah);

        if (count($kuota) !== 6 || array_diff(self::LEVEL, array_keys($kuota))) {
            return false;
        }

        foreach (self::LEVEL as $c) {
            $nilaiTidakValid = ! is_int($kuota[$c])
                || $kuota[$c] < min(1, $kapasitas[$c])
                || $kuota[$c] > $kapasitas[$c];

            if ($nilaiTidakValid) {
                return false;
            }
        }

        return array_sum($kuota) === $jumlah && $kuota['C5'] + $kuota['C6'] === 2;
    }

    private function periksaKapasitas(array $kapasitas, int $jumlah): void
    {
        $strukturTidakValid = $jumlah < 6
            || $jumlah > 8
            || count($kapasitas) !== 6
            || array_diff(self::LEVEL, array_keys($kapasitas));

        if ($strukturTidakValid) {
            throw new InvalidArgumentException(
                'Jumlah soal atau struktur kapasitas Bloom tidak valid.'
            );
        }

        foreach ($kapasitas as $n) {
            if (! is_int($n) || $n < 0) {
                throw new InvalidArgumentException(
                    'Kapasitas harus bilangan bulat nonnegatif.'
                );
            }
        }
    }
}