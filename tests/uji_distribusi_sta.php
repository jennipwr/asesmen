<?php

require __DIR__ . '/../app/Services/DistribusiSoal.php';

use App\Services\DistribusiSoal;

$d = new DistribusiSoal();

function cek($nama, $aktual, $harapan)
{
    if ($aktual !== $harapan) {
        throw new RuntimeException(
            $nama . ': ' . json_encode($aktual) . ' != ' . json_encode($harapan)
        );
    }

    echo "OK: {$nama}\n";
}

function profil($d, $benar, $salah = 0, $ragu = [])
{
    $a = array_fill(0, $benar, ['benar' => true, 'keyakinan' => 3]);

    foreach ($ragu as $i => $k) {
        $a[$i]['keyakinan'] = $k;
    }

    $salahList = array_fill(0, $salah, ['benar' => false, 'keyakinan' => 3]);

    return $d->ringkasanTopik(array_merge($a, $salahList));
}

// STA tabel 3.14
$q = array_fill_keys(['A', 'B', 'C', 'D', 'E'], 6);
$p = [];
foreach ([5, 4, 3, 2, 4] as $i => $b) {
    $p[chr(65 + $i)] = profil($d, $b, 6 - $b);
}
cek('STA tabel 3.14', $d->rencana($q, $p, 70), [
    'jenis' => 'remedial',
    'kuota' => [
        'A' => 5,
        'B' => 6,
        'C' => 6,
        'D' => 7,
        'E' => 6,
    ],
]);

// STA tabel 3.15
$p = [
    'A' => profil($d, 6),
    'B' => profil($d, 6, 0, [1]),
    'C' => profil($d, 5, 1),
    'D' => profil($d, 6),
    'E' => profil($d, 6, 0, [2]),
];
cek('STA tabel 3.15', $d->rencana($q, $p, 70), [
    'jenis' => 'penguatan',
    'kuota' => [
        'A' => 5,
        'B' => 7,
        'C' => 7,
        'D' => 5,
        'E' => 6,
    ],
]);

// 21 soal tetap
$q = [1 => 7, 2 => 7, 3 => 7];
cek(
    '21 soal tetap',
    $d->rencana($q, [
        1 => profil($d, 7),
        2 => profil($d, 3, 4),
        3 => profil($d, 4, 3),
    ], 70),
    [
        'jenis' => 'remedial',
        'kuota' => [1 => 6, 2 => 8, 3 => 7],
    ]
);

// Semua gagal
cek(
    'semua gagal',
    $d->rencana($q, array_fill_keys(array_keys($q), profil($d, 3, 4)), 70),
    [
        'jenis' => 'remedial',
        'kuota' => $q,
    ]
);

// Semua sempurna
cek(
    'semua sempurna',
    $d->rencana($q, array_fill_keys(array_keys($q), profil($d, 7)), 70),
    [
        'jenis' => 'mandiri',
        'kuota' => $q,
    ]
);

// CBM sama
cek(
    'CBM sama',
    $d->rencana($q, array_fill_keys(array_keys($q), profil($d, 7, 0, [1])), 70),
    [
        'jenis' => 'penguatan',
        'kuota' => $q,
    ]
);

// CBM semua positif berbeda
cek(
    'CBM semua positif berbeda',
    $d->rencana($q, [
        1 => profil($d, 7, 0, [2]),
        2 => profil($d, 7, 0, [1]),
        3 => profil($d, 6, 1),
    ], 70),
    [
        'jenis' => 'penguatan',
        'kuota' => [1 => 6, 2 => 7, 3 => 8],
    ]
);

// Seri ID numerik
cek(
    'seri ID numerik',
    $d->rencana(
        [10 => 7, 2 => 7, 1 => 7],
        [
            10 => profil($d, 3, 4),
            2 => profil($d, 3, 4),
            1 => profil($d, 7),
        ],
        70
    ),
    [
        'jenis' => 'remedial',
        'kuota' => [10 => 7, 2 => 8, 1 => 6],
    ]
);

// Tanpa jawaban valid
cek(
    'tanpa jawaban valid',
    $d->rencana($q, [
        1 => profil($d, 7),
        2 => profil($d, 7),
        3 => $d->ringkasanTopik([]),
    ], 70),
    [
        'jenis' => 'remedial',
        'kuota' => $q,
    ]
);

// Enam skor CBM
$kombinasiCbm = [
    [true, 1],
    [true, 2],
    [true, 3],
    [false, 1],
    [false, 2],
    [false, 3],
];
cek(
    'enam skor CBM',
    array_map(fn ($v) => $d->skorCBM(...$v), $kombinasiCbm),
    [1, 2, 3, 0, -2, -6]
);

// Donor minimum enam
$q = [1 => 6, 2 => 6, 3 => 6, 4 => 6];
$p = [
    1 => profil($d, 6),
    2 => profil($d, 2, 4),
    3 => profil($d, 6),
    4 => profil($d, 3, 3),
];
cek(
    'donor minimum enam',
    $d->rencana($q, $p, 70, array_fill_keys(array_keys($q), 6)),
    [
        'jenis' => 'remedial',
        'kuota' => $q,
    ]
);

// Uraian dan donor minimum
$q = [1 => 7, 2 => 7, 3 => 7];
$p = [
    1 => $d->ringkasanTopik(
        array_fill(0, 5, ['benar' => true, 'keyakinan' => 3]),
        [1, 1]
    ),
    2 => $d->ringkasanTopik(
        array_merge(
            array_fill(0, 4, ['benar' => true, 'keyakinan' => 3]),
            [['benar' => false, 'keyakinan' => 3]]
        ),
        [0, 0]
    ),
    3 => profil($d, 3, 4),
];
cek(
    'uraian dan donor minimum',
    $d->rencana($q, $p, 70, [1 => 6, 2 => 6, 3 => 6]),
    [
        'jenis' => 'remedial',
        'kuota' => [1 => 6, 2 => 7, 3 => 8],
    ]
);

// Contoh 4 topik yang dibahas: 2 kuota dibagi proporsional (1 dan 1).
$q = array_fill_keys(['A', 'B', 'C', 'D'], 6);
$p = [
    'A' => $d->ringkasanTopik(array_fill(0, 4, ['benar' => true, 'keyakinan' => 3]), [1, 1]),
    'B' => $d->ringkasanTopik(profilJawaban(2, 2), [0.6, 0.4]),
    'C' => $d->ringkasanTopik(profilJawaban(3, 1), [1, 1]),
    'D' => $d->ringkasanTopik(profilJawaban(2, 2), [1, 1]),
];

cek('Remedial 24 soal: A5 B7 C5 D7', $d->rencana($q, $p, 70), [
    'jenis' => 'remedial',
    'kuota' => ['A' => 5, 'B' => 7, 'C' => 5, 'D' => 7],
]);

// D tidak memiliki stok tambahan. Kedua kuota masih bisa masuk ke B.
cek('Remedial stok D terbatas', $d->rencana($q, $p, 70, [], ['D' => 6]), [
    'jenis' => 'remedial',
    'kuota' => ['A' => 5, 'B' => 8, 'C' => 5, 'D' => 6],
]);

// Keduanya tidak memiliki stok tambahan: tidak ada donasi yang dilakukan.
cek('Semua penerima tidak memiliki stok tambahan', $d->rencana($q, $p, 70, [], [
    'B' => 6,
    'D' => 6,
]), [
    'jenis' => 'remedial',
    'kuota' => $q,
]);

$p = [
    'A' => $d->ringkasanTopik(profilJawaban(4), [1, 1]),
    'B' => $d->ringkasanTopik(profilJawaban(4), [0.4, 0.9]),
    'C' => $d->ringkasanTopik(profilJawaban(4), [1, 1]),
    'D' => $d->ringkasanTopik(profilJawaban(3, 1), [1, 1]),
];

cek('Penguatan termasuk uraian', $d->rencana($q, $p, 70), [
    'jenis' => 'penguatan',
    'kuota' => ['A' => 5, 'B' => 7, 'C' => 5, 'D' => 7],
]);

cek('Bobot uraian terpakai dalam penguatan', $p['B']['jumlah_bermasalah_total'], 2);
cek('Mastery uraian parsial', $p['B']['mastery'], 88.33);
cek('Normalisasi kebutuhan topik', round($p['B']['prioritas_penguatan'], 6), 0.116667);

// STA: apabila semua prioritas positif, topik prioritas relatif kecil boleh berdonasi.
$q = ['A' => 6, 'B' => 6];
$p = [
    'A' => $d->ringkasanTopik(profilJawaban(4), [0.9, 1]),
    'B' => $d->ringkasanTopik(profilJawaban(3, 1), [1, 1]),
];

cek('Donor relatif penguatan meski uraian belum sempurna', $d->rencana($q, $p, 70), [
    'jenis' => 'penguatan',
    'kuota' => ['A' => 5, 'B' => 7],
]);

cek('Semua uraian kurang dengan bobot yang sama', $d->rencana(
    $q,
    array_fill_keys(array_keys($q), $p['A']),
    70
), [
    'jenis' => 'penguatan',
    'kuota' => $q,
]);

cek('Uraian tanpa PG tetap memiliki prioritas', $d->ringkasanTopik([], [0.5])['prioritas_penguatan'], 0.5);
cek('Largest remainder dengan batas penerima', $d->alokasiTambahan(
    4,
    ['A' => 90, 'B' => 9, 'C' => 1],
    ['A' => 1, 'B' => 2, 'C' => 1]
), ['A' => 1, 'B' => 2, 'C' => 1]);

function profilJawaban(int $benar, int $salah = 0): array
{
    return array_merge(
        array_fill(0, $benar, ['benar' => true, 'keyakinan' => 3]),
        array_fill(0, $salah, ['benar' => false, 'keyakinan' => 3])
    );
}

echo "Semua skenario STA dan normalisasi berhasil.\n";
