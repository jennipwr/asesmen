<?php

require __DIR__ . '/../app/Services/HasilUraianNlp.php';

use App\Services\HasilUraianNlp;

$r = [
    ['weight' => 60],
    ['weight' => 40],
];

$d = [
    'status' => 'berhasil',
    'status_penilaian' => 'final',
    'total_score' => 80,
    'max_score' => 100,
    'normalized_score' => 0.8,
    'feedback' => 'Baik',
    'criteria_scores' => [
        [
            'criterion_id' => 'R01',
            'score' => 60,
            'max_score' => 60,
            'feedback' => 'Lengkap',
        ],
        [
            'criterion_id' => 'R02',
            'score' => 20,
            'max_score' => 40,
            'feedback' => 'Sebagian',
        ],
    ],
];

// Uji variasi skor valid
foreach ([0, 20, 40] as $score) {
    $x = $d;
    $x['criteria_scores'][1]['score'] = $score;
    $x['total_score'] = 60 + $score;
    $x['normalized_score'] = (60 + $score) / 100;

    $hasil = HasilUraianNlp::petakan($x, $r);

    if ($hasil['skor_normalisasi'] != $x['normalized_score']) {
        throw new Exception('Skor salah');
    }

    echo "Skor {$x['total_score']}: OK\n";
}

// Uji kasus respons tidak valid
$bad = [$d + [], $d, $d, $d, $d];
$bad[0]['normalized_score'] = 0;
$bad[1]['criteria_scores'][1]['criterion_id'] = 'R01';
$bad[2]['criteria_scores'][1]['score'] = 41;
$bad[3]['status'] = 'gagal';
$bad[4]['criteria_scores'] = [];

foreach ($bad as $i => $x) {
    try {
        HasilUraianNlp::petakan($x, $r);
    } catch (RuntimeException $e) {
        echo "Invalid {$i}: OK\n";
        continue;
    }

    throw new Exception('Respons invalid diterima');
}

// Pembulatan empat desimal oleh Python masih diterima.
$x = $d;
$x['criteria_scores'][1]['score'] = 20.003;
$x['total_score'] = 80.003;
$x['normalized_score'] = 0.8000;
$hasil = HasilUraianNlp::petakan($x, $r);
if (abs($hasil['skor_normalisasi'] - 0.80003) > 0.000001) {
    throw new RuntimeException('Toleransi pembulatan tidak sesuai.');
}
echo "Pembulatan NLP: OK\n";
