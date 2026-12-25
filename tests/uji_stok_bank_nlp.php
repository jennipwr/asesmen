<?php

require __DIR__ . '/../app/Services/StokBankNlp.php';

$s = new App\Services\StokBankNlp();

$b = [
    'T|C1' => 1,
    'T|C5' => 2,
    'T|C6' => 0,
];

$c = [
    'T|C1' => 5,
    'T|C5' => 3,
    'T|C6' => 0,
];

$kasus = [
    [1, [], 3],
    [2, [], 5],
    [2, ['T|C1' => 2, 'T|C5' => 1], 2],
    [1, ['T|C1' => 4, 'T|C5' => 2], 0],
];

foreach ($kasus as [$f, $ada, $expected]) {
    $hasil = $s->hitung($b, $c, $ada, $f);
    $totalKurang = array_sum(array_column($hasil, 'kurang'));

    if ($totalKurang !== $expected) {
        throw new RuntimeException('Hitung stok gagal.');
    }
}

try {
    $s->hitung($b, $c, [], 3);
    throw new LogicException('Faktor invalid diterima.');
} catch (RuntimeException $e) {
    // Expected exception
}

echo "5 uji stok bank NLP berhasil.\n";