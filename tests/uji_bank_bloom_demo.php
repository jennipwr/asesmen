<?php

require __DIR__ . '/../app/Services/BankBloomDemo.php';
require __DIR__ . '/../app/Services/DistribusiSoal.php';
require __DIR__ . '/../app/Services/DistribusiBloom.php';

use App\Services\BankBloomDemo;
use App\Services\DistribusiSoal;
use App\Services\DistribusiBloom;

$bank = new BankBloomDemo();
$distribusi = new DistribusiSoal();
$bloom = new DistribusiBloom($distribusi);

for ($i = 0; $i < 3; $i++) {
    $rows = $bank->daftar($i);
    $stok = array_count_values(array_column($rows, 'level'));

    if (count($rows) !== 18 || count(array_unique(array_column($rows, 'stem'))) !== 18) {
        throw new RuntimeException('Jumlah soal atau duplikasi.');
    }

    foreach ($rows as $row) {
        if (in_array($row['level'], ['C5', 'C6'], true)) {
            if ($row['opsi'] || array_sum(array_column($row['rubrik'], 'weight')) !== 100 || ! $row['acuan']) {
                throw new RuntimeException('Rubrik tidak valid.');
            }
        } elseif (count(array_unique($row['opsi'])) !== 4) {
            throw new RuntimeException('Opsi tidak valid.');
        }
    }

    foreach (range(7, 8) as $jumlah) {
        $awal = $bloom->awal($jumlah);
        $bloom->pastikanLayak($awal, $awal, $jumlah, $stok);

        foreach (array_keys($awal) as $level) {
            $custom = $bloom->awal(6);
            $custom[$level] += $jumlah - 6;

            $bloom->pastikanLayak($custom, $custom, $jumlah, $stok);

            // Gunakan satu Bloom lemah yang masih memiliki stok tambahan.
            $target = null;

            foreach (array_keys($custom) as $c) {
                if ($stok[$c] > $custom[$c]) {
                    $target = $c;
                    break;
                }
            }

            if ($target === null) {
                throw new RuntimeException('Tidak ada target dengan stok tambahan.');
            }

            $profil = in_array($target, ['C5', 'C6'], true)
                ? $distribusi->ringkasanTopik([], [0.5])
                : $distribusi->ringkasanTopik([
                    ['benar' => false, 'keyakinan' => 3],
                ]);

            $adaptif = $bloom->adaptif(
                $custom,
                $jumlah + 1,
                [$target => $profil],
                $stok,
                'penguatan'
            );

            if (array_sum($adaptif) !== $jumlah + 1
                || $adaptif[$target] !== $custom[$target] + 1
                || min($adaptif) < 1) {
                throw new RuntimeException('Distribusi adaptif tidak valid.');
            }
        }
    }
}

echo "OK: 3 topik, 54 soal, 18 uraian, rubrik, stok, kuota khusus dan adaptif\n";
