<?php

require __DIR__ . '/../app/Services/SimpanBankNlp.php';

$s = new App\Services\SimpanBankNlp();

function cek($ok)
{
    if (! $ok) {
        throw new RuntimeException('Uji gagal');
    }
}

// Uji soal pilihan ganda (C1)
$item = [
    'question_id' => 'q1',
    'plan_id' => 'p1',
    'ref_topik' => 'T-1',
    'bloom' => 'C1',
    'target_ids' => ['t1'],
    'assessed_target_ids' => ['t1'],
    'evidence' => [
        't1' => [
            ['chunk_id' => 'p1', 'quote' => 'Bukti'],
        ],
    ],
    'review' => [
        'layak' => true,
        'quality' => true,
        'consistent' => true,
        'supported' => true,
        'bloom' => 'C1',
        'jawaban' => 'B',
    ],
    'question' => [
        'stem' => 'Pertanyaan?',
        'explanation' => 'Penjelasan',
        'options' => ['Satu', 'Dua', 'Tiga', 'Empat'],
        'key' => 'B',
    ],
    'display_key' => 'D',
];

$r = $s->petakan($item);
cek(
    count($r['opsi']) === 4
    && $r['opsi'][1]['is_benar']
    && ! $r['opsi'][3]['is_benar']
);

// Uji soal uraian (C5)
$item['bloom'] = 'C5';
$item['review']['bloom'] = 'C5';
$item['review']['jawaban'] = 'ESSAY';
$item['question'] = [
    'stem' => 'Evaluasi kasus',
    'explanation' => 'Penjelasan',
    'expected_answer' => 'Acuan',
    'alternative_answers' => 'Alternatif',
    'rubric' => [
        [
            'criterion' => 'A',
            'weight' => 40,
            'full' => 'Lengkap',
            'partial' => 'Sebagian',
            'zero' => 'Kosong',
        ],
        [
            'criterion' => 'B',
            'weight' => 60,
            'full' => 'Lengkap',
            'partial' => 'Sebagian',
            'zero' => 'Kosong',
        ],
    ],
];

$r = $s->petakan($item);
cek(
    $r['opsi'] === []
    && $r['soal']['rubrik_json'] === $item['question']['rubric']
);

// Uji validasi kasus tidak valid
foreach (['rubrik', 'review', 'evidence'] as $case) {
    $bad = $item;

    if ($case === 'rubrik') {
        $bad['question']['rubric'][0]['weight'] = 10;
    }

    if ($case === 'review') {
        $bad['review']['layak'] = false;
    }

    if ($case === 'evidence') {
        $bad['evidence'] = [];
    }

    $rejected = false;

    try {
        $s->petakan($bad);
    } catch (RuntimeException $e) {
        $rejected = true;
    }

    cek($rejected);
}

foreach (['id_duplikat', 'rubrik_bukan_array', 'id_rubrik_salah', 'evidence_bukan_array'] as $kasus) {
    $buruk = $item;

    if ($kasus === 'id_duplikat') {
        $buruk['target_ids'][] = 't1';
    } elseif ($kasus === 'rubrik_bukan_array') {
        $buruk['question']['rubric'][0] = 'tidak valid';
    } elseif ($kasus === 'id_rubrik_salah') {
        $buruk['question']['rubric'][0]['criterion_id'] = 'R02';
    } else {
        $buruk['evidence']['t1'][0] = 'tidak valid';
    }

    $ditolak = false;
    try {
        $s->petakan($buruk);
    } catch (RuntimeException $e) {
        $ditolak = true;
    }
    cek($ditolak);
    echo "OK: {$kasus} ditolak\n";
}

$bukti = ['quote' => 'Bukti', 'pages' => [14], 'start' => 0, 'end' => 5];
cek($s->buktiSesuai($bukti, 'Bukti sumber.', 14, 15));
cek(! $s->buktiSesuai($bukti, 'Sumber berbeda.', 14, 15));
cek(! $s->buktiSesuai($bukti, 'Bukti sumber.', 15, 16));
$bukti['start'] = 1;
cek(! $s->buktiSesuai($bukti, 'Bukti sumber.', 14, 15));
echo "OK: validasi kutipan, halaman dan offset\n";

echo "Semua uji pemetaan bank NLP berhasil.\n";