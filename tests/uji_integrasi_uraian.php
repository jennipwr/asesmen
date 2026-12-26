<?php

use App\Jobs\NilaiUraian;
use App\Models\JawabanMahasiswa;
use App\Models\Mahasiswa;
use App\Models\PercobaanAsesmen;
use App\Services\NlpClient;
use App\Services\PenilaianLatihanService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Konfigurasi database SQLite in-memory & mock NLP
config([
    'database.default' => 'uji_uraian',
    'database.connections.uji_uraian' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ],
    'cache.default' => 'array',
    'queue.default' => 'sync',
    'queue.connections.database.retry_after' => 3900,
    'nlp.base_url' => 'http://mock.invalid',
    'nlp.grade_path' => '/grade-essay',
]);

DB::purge('uji_uraian');

$isIsolated = DB::connection()->getDriverName() === 'sqlite'
    && DB::connection()->getDatabaseName() === ':memory:';

if (! $isIsolated) {
    throw new RuntimeException('Database tidak terisolasi');
}

Bus::fake();
Http::preventStrayRequests();

function cek($ok, $label)
{
    if (! $ok) {
        throw new RuntimeException($label);
    }

    echo "{$label}: OK\n";
}

// Skema tabel sementara
$tables = [
    'mahasiswa' => 'nrp TEXT PRIMARY KEY',
    'pertemuan' => 'id_pertemuan INTEGER PRIMARY KEY, nomor_pertemuan INTEGER, status_pertemuan TEXT',
    'percobaan_asesmen' => 'id_percobaan INTEGER PRIMARY KEY, nrp_mahasiswa TEXT, id_pertemuan INTEGER, status_percobaan TEXT, status_hasil TEXT, batas_penguasaan_snapshot REAL, waktu_selesai TEXT, jumlah_benar INTEGER, jumlah_salah INTEGER, nilai_akhir REAL, ringkasan_hasil TEXT',
    'laporan_soal' => 'id_laporan INTEGER PRIMARY KEY, id_soal_percobaan INTEGER, status_laporan TEXT',
    'soal_percobaan' => 'id_soal_percobaan INTEGER PRIMARY KEY, id_percobaan INTEGER, id_topik INTEGER, nomor_urut INTEGER, tipe_soal_snapshot TEXT, pertanyaan_snapshot TEXT, opsi_snapshot TEXT, jawaban_benar_snapshot TEXT, rubrik_snapshot TEXT, jawaban_acuan_snapshot TEXT, alternatif_jawaban_snapshot TEXT, metadata_soal_snapshot TEXT',
    'jawaban_mahasiswa' => 'id_jawaban INTEGER PRIMARY KEY, id_soal_percobaan INTEGER UNIQUE, id_opsi_dipilih INTEGER, jawaban_dipilih_snapshot TEXT, tingkat_keyakinan INTEGER, is_benar INTEGER, jawaban_teks TEXT, skor_normalisasi REAL, status_penilaian TEXT, detail_rubrik_json TEXT, umpan_balik TEXT',
    'rekomendasi_belajar' => 'id_rekomendasi_belajar INTEGER PRIMARY KEY, id_percobaan INTEGER, id_chunk INTEGER, alasan_rekomendasi TEXT',
    'chunk_materi' => 'id_chunk INTEGER PRIMARY KEY, id_topik INTEGER, status_chunk TEXT, nomor_chunk INTEGER',
    'hasil_topik_percobaan' => 'id_hasil_topik INTEGER PRIMARY KEY, id_percobaan INTEGER, id_topik INTEGER, jumlah_soal INTEGER, jumlah_benar INTEGER, jumlah_salah INTEGER, persentase REAL, skor_kelemahan REAL, penjelasan_hasil TEXT',
    'progres_pertemuan' => 'id_progres INTEGER PRIMARY KEY, nrp_mahasiswa TEXT, id_pertemuan INTEGER, id_percobaan_sumber INTEGER, akses_dibuka_pada TEXT, status_penguasaan TEXT, perlu_remedial INTEGER',
];

foreach ($tables as $table => $columns) {
    DB::statement("CREATE TABLE {$table} ({$columns}, created_at TEXT, updated_at TEXT)");
}

// Seed data awal
DB::table('mahasiswa')->insert(['nrp' => 'TEST']);
DB::table('chunk_materi')->insert(['id_chunk' => 1, 'id_topik' => 1, 'status_chunk' => 'aktif', 'nomor_chunk' => 1]);

DB::table('pertemuan')->insert([
    [
        'id_pertemuan' => 1,
        'nomor_pertemuan' => 1,
        'status_pertemuan' => 'published',
    ],
    [
        'id_pertemuan' => 2,
        'nomor_pertemuan' => 3,
        'status_pertemuan' => 'published',
    ],
]);

DB::table('percobaan_asesmen')->insert([
    'id_percobaan' => 1,
    'nrp_mahasiswa' => 'TEST',
    'id_pertemuan' => 1,
    'status_percobaan' => 'dikerjakan',
    'status_hasil' => 'belum_dinilai',
    'batas_penguasaan_snapshot' => 70,
]);

$rubrik = [['criterion' => 'Konsep', 'weight' => 100, 'full' => 'Tepat', 'partial' => 'Sebagian', 'zero' => 'Salah']];

for ($i = 1; $i <= 6; $i++) {
    $essay = $i > 4;
    $stem = "Soal {$i}";

    DB::table('soal_percobaan')->insert([
        'id_soal_percobaan' => $i,
        'id_percobaan' => 1,
        'id_topik' => 1,
        'nomor_urut' => $i,
        'tipe_soal_snapshot' => $essay ? 'uraian' : 'pilihan_ganda',
        'pertanyaan_snapshot' => $stem,
        'opsi_snapshot' => json_encode([
            ['label_opsi' => 'A'],
            ['label_opsi' => 'B'],
        ]),
        'jawaban_benar_snapshot' => 'A',
        'rubrik_snapshot' => json_encode($rubrik),
        'jawaban_acuan_snapshot' => 'Acuan',
        'alternatif_jawaban_snapshot' => 'Alternatif',
        'metadata_soal_snapshot' => json_encode([
            'private_item' => [
                'assessed_target_ids' => ['t1'],
                'evidence' => ['t1' => [['chunk_id' => 'p1', 'quote' => 'Bukti']]],
                'question' => [
                    'expected_answer' => 'Acuan',
                    'alternative_answers' => 'Alternatif',
                    'stem' => $stem,
                    'rubric' => $rubrik,
                ],
            ],
        ]),
    ]);
}

// Proses jawaban awal (4 PG + 2 uraian)
$service = $app->make(PenilaianLatihanService::class);
$nlp = $app->make(NlpClient::class);
$p = PercobaanAsesmen::findOrFail(1);

$service->prosesJawaban(
    Mahasiswa::findOrFail('TEST'),
    $p,
    [
        'aksi' => 'selesai',
        'jawaban' => [1 => 'A', 2 => 'A', 3 => 'B', 4 => 'A'],
        'keyakinan' => [1 => 3, 2 => 3, 3 => 3, 4 => 3],
        'jawaban_teks' => [5 => 'C5', 6 => 'C6'],
    ]
);

cek(JawabanMahasiswa::where('status_penilaian', 'final')->count() === 4, 'PG final');
cek($p->fresh()->status_hasil === 'belum_dinilai', 'Menunggu uraian');
Bus::assertDispatched(NilaiUraian::class);

// Mock respons HTTP NLP (percobaan pertama C6 gagal 503)
$retry = false;
$calls = [];

Http::fake([
    'http://mock.invalid/*' => function ($request) use (&$retry, &$calls) {
        $answer = $request['answer'];
        $calls[] = $answer;

        if ($answer === 'C6' && ! $retry) {
            return Http::response(['error' => 'mock'], 503);
        }

        $score = $answer === 'C5' ? 80 : 60;

        return Http::response([
            'status' => 'berhasil',
            'status_penilaian' => 'final',
            'total_score' => $score,
            'max_score' => 100,
            'normalized_score' => $score / 100,
            'criteria_scores' => [
                [
                    'criterion_id' => 'R01',
                    'score' => $score,
                    'max_score' => 100,
                    'feedback' => 'Mock',
                ],
            ],
            'feedback' => 'Mock',
        ]);
    },
]);

// Eksekusi job pertama
$job = new NilaiUraian(1);
$job->handle($nlp, $service);

$j = fn ($i) => JawabanMahasiswa::where('id_soal_percobaan', $i)->firstOrFail();

cek(
    $j(5)->status_penilaian === 'final' && abs($j(5)->skor_normalisasi - 0.8) < 1e-6,
    'C5 final 0.8'
);
cek(
    $j(6)->status_penilaian === 'gagal' && $j(6)->skor_normalisasi === null,
    '503 bukan skor nol'
);
cek(
    $p->fresh()->status_hasil === 'belum_dinilai' && $p->hasilTopik()->count() === 0,
    'Finalisasi ditahan'
);

// Eksekusi ulang (retry C6 berhasil)
$retry = true;
(new NilaiUraian(1))->handle($nlp, $service);

cek($calls === ['C5', 'C6', 'C6'], 'Retry melewati C5');
cek(
    $j(6)->status_penilaian === 'final' && abs($j(6)->skor_normalisasi - 0.6) < 1e-6,
    'C6 final 0.6'
);
cek(
    $p->fresh()->status_hasil === 'final' && abs($p->fresh()->nilai_akhir - 73.33) < 1e-6,
    'Nilai akhir 73.33'
);
cek(
    abs($p->hasilTopik()->firstOrFail()->persentase - 73.33) < 1e-6,
    'Mastery 73.33'
);
cek($p->rekomendasi()->count() === 1, 'Rekomendasi penguatan walau lulus KKM');

$progresTuntas = DB::table('progres_pertemuan')
    ->where('id_pertemuan', 1)
    ->value('status_penguasaan') === 'tuntas';
$aksesPertemuan2 = DB::table('progres_pertemuan')
    ->where('id_pertemuan', 2)
    ->exists();

cek($progresTuntas && $aksesPertemuan2, 'Akses lanjutan melewati nomor pertemuan yang tidak published');

// Uji idempotensi finalisasi
$service->finalisasi(1);
cek($p->hasilTopik()->count() === 1, 'Finalisasi idempoten');

// Percobaan baru dengan jawaban PG final yang belum konsisten.
DB::table('percobaan_asesmen')->insert([
    'id_percobaan' => 2,
    'nrp_mahasiswa' => 'TEST',
    'id_pertemuan' => 1,
    'status_percobaan' => 'selesai',
    'status_hasil' => 'belum_dinilai',
    'batas_penguasaan_snapshot' => 70,
]);
$soalBaru = (array) DB::table('soal_percobaan')->where('id_soal_percobaan', 1)->first();
$soalBaru['id_soal_percobaan'] = 7;
$soalBaru['id_percobaan'] = 2;
DB::table('soal_percobaan')->insert($soalBaru);
$jawabanBaru = (array) DB::table('jawaban_mahasiswa')->where('id_soal_percobaan', 1)->first();
unset($jawabanBaru['id_jawaban']);
$jawabanBaru['id_soal_percobaan'] = 7;
$jawabanBaru['skor_normalisasi'] = 1.2;
DB::table('jawaban_mahasiswa')->insert($jawabanBaru);
$service->finalisasi(2);
$p2 = PercobaanAsesmen::findOrFail(2);
cek($p2->status_hasil === 'belum_dinilai' && $p2->hasilTopik()->count() === 0, 'Skor di luar rentang tidak difinalisasi');

DB::table('jawaban_mahasiswa')->where('id_soal_percobaan', 7)->update(['skor_normalisasi' => 0]);
$service->finalisasi(2);
cek($p2->fresh()->status_hasil === 'belum_dinilai', 'Skor PG tidak konsisten ditolak');

DB::table('jawaban_mahasiswa')->where('id_soal_percobaan', 7)->update(['skor_normalisasi' => 1]);
$service->finalisasi(2);
cek($p2->fresh()->status_hasil === 'final', 'Data valid dapat difinalisasi');
cek(abs($p->fresh()->nilai_akhir - 73.33) < 1e-6, 'Nilai historis tetap');

echo "SELESAI: SQLite in-memory, tanpa API asli.\n";