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

echo "5 uji pemetaan bank NLP berhasil.\n";