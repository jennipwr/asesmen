<?php

require __DIR__ . '/../app/Services/BlueprintBloomNlp.php';

use App\Services\BlueprintBloomNlp;

$s = new BlueprintBloomNlp();

function cek(bool $ok): void
{
    if (! $ok) {
        throw new RuntimeException('Uji gagal.');
    }
}

function kapasitas(array $n): array
{
    return array_combine(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'], $n);
}

cek($s->jumlahMinimum(3) === 7 && $s->jumlahMinimum(4) === 6);

$kasus = [
    [75, 91, 50, 57, 21, 4],
    [90, 121, 91, 205, 42, 14],
    [13, 20, 11, 11, 3, 0],
    [52, 64, 38, 71, 18, 4],
    [0, 8, 0, 0, 0, 2],
];

foreach ($kasus as $i => $n) {
    $c = kapasitas($n);

    foreach ([6, 7, 8] as $q) {
        for ($j = 0; $j < 100; $j++) {
            $b = $s->rekomendasi($c, $q);
            cek($s->validasi($b, $c, $q));

            if ($i === 2) {
                cek($b['C5'] === 2 && $b['C6'] === 0);
            }
        }

        echo 'Kasus ' . ($i + 1) . ' / ' . $q . ' soal: ' . implode(', ', $b) . PHP_EOL;
    }
}

$kasusKurang = [
    [1, 1, 1, 1, 1, 0],
    [0, 0, 0, 0, 5, 5],
    [9, 9, 9, 9, 0, 0],
];

foreach ($kasusKurang as $n) {
    try {
        $s->rekomendasi(kapasitas($n), 7);
        throw new RuntimeException('Seharusnya ditolak.');
    } catch (InvalidArgumentException $e) {
        echo 'Kapasitas kurang: ditolak' . PHP_EOL;
    }
}

$c = kapasitas($kasus[0]);
$b = $s->rekomendasi($c, 7);
$b['C6'] = 0;
$b['C5'] = 2;

cek(! $s->validasi($b, $c, 7));

echo 'Semua uji blueprint NLP berhasil.' . PHP_EOL;