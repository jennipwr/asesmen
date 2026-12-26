<?php

use App\Models\LaporanSoal;
use App\Models\Soal;
use App\Services\NlpClient;
use App\Services\RevisiSoalNlp;
use App\Services\ValidasiSoalBank;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

config([
    'database.default' => 'uji_revisi',
    'database.connections.uji_revisi' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ],
    'nlp.base_url' => 'http://mock.invalid',
    'nlp.review_path' => '/review',
    'nlp.timeout' => 120,
]);

DB::purge('uji_revisi');

if (DB::connection()->getDriverName() !== 'sqlite'
    || DB::connection()->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Database uji tidak terisolasi.');
}

Http::preventStrayRequests();

function cek($valid, string $label): void
{
    if (! $valid) {
        throw new RuntimeException($label);
    }

    echo "OK: {$label}\n";
}

function ditolak(callable $aksi, string $label): void
{
    try {
        $aksi();
    } catch (ValidationException $e) {
        cek(isset($e->errors()['revisi']), $label);
        return;
    }

    throw new RuntimeException("Seharusnya ditolak: {$label}");
}

// Hanya tabel yang dibutuhkan pengujian. Database asli tidak disentuh.
$tabel = [
    'users' => 'id_user INTEGER PRIMARY KEY, nama TEXT',
    'mahasiswa' => 'nrp TEXT PRIMARY KEY, id_user INTEGER',
    'topik_materi' => 'id_topik INTEGER PRIMARY KEY, id_materi INTEGER',
    'chunk_materi' => 'id_chunk INTEGER PRIMARY KEY, id_topik INTEGER, ref_chunk_nlp TEXT, isi_teks TEXT, halaman_mulai INTEGER, halaman_selesai INTEGER',
    'soal' => 'id_soal INTEGER PRIMARY KEY, id_topik INTEGER, id_chunk INTEGER, tipe_soal TEXT, level_kognitif TEXT, pertanyaan TEXT, penjelasan_jawaban TEXT, status_validasi TEXT, is_aktif INTEGER, versi INTEGER, fingerprint_soal TEXT, metadata_nlp_json TEXT, rubrik_json TEXT, jawaban_acuan TEXT, alternatif_jawaban TEXT',
    'opsi_soal' => 'id_opsi INTEGER PRIMARY KEY, id_soal INTEGER, label_opsi TEXT, isi_opsi TEXT, is_benar INTEGER',
    'laporan_soal' => 'id_laporan INTEGER PRIMARY KEY, id_soal_percobaan INTEGER, nrp_pelapor TEXT, kategori TEXT, alasan_laporan TEXT, status_laporan TEXT, waktu_selesai TEXT',
    'soal_percobaan' => 'id_soal_percobaan INTEGER PRIMARY KEY, id_soal INTEGER, id_topik INTEGER, versi_soal_snapshot INTEGER, tipe_soal_snapshot TEXT, pertanyaan_snapshot TEXT, penjelasan_snapshot TEXT, jawaban_benar_snapshot TEXT, opsi_snapshot TEXT, metadata_soal_snapshot TEXT, rubrik_snapshot TEXT, jawaban_acuan_snapshot TEXT, alternatif_jawaban_snapshot TEXT',
    'pemeriksaan_laporan_soal' => 'id_pemeriksaan INTEGER PRIMARY KEY, id_laporan INTEGER, pemeriksaan_ke INTEGER, status_pemeriksaan TEXT, rekomendasi_ai TEXT, usulan_revisi TEXT, hasil_pemeriksaan TEXT, model_ai TEXT, versi_prompt TEXT, confidence_ai REAL, keputusan_akhir TEXT, sumber_keputusan TEXT, alasan_keputusan TEXT, diputuskan_pada TEXT, diterapkan_pada TEXT',
    'riwayat_perubahan_soal' => 'id_perubahan_soal INTEGER PRIMARY KEY, id_soal INTEGER, id_pemeriksaan INTEGER, versi_sebelum INTEGER, versi_sesudah INTEGER, data_sebelum TEXT, data_sesudah TEXT, alasan TEXT',
    'notifikasi' => 'id_notifikasi INTEGER PRIMARY KEY, id_user INTEGER, id_laporan INTEGER, pesan TEXT',
    'percobaan_asesmen' => 'id_percobaan INTEGER PRIMARY KEY, nilai_akhir REAL',
    'jawaban_mahasiswa' => 'id_jawaban INTEGER PRIMARY KEY, id_soal_percobaan INTEGER, skor_normalisasi REAL',
    'permintaan_stok_nlp' => 'id_laporan INTEGER PRIMARY KEY, status TEXT',
];

foreach ($tabel as $nama => $kolom) {
    DB::statement("CREATE TABLE {$nama} ({$kolom}, created_at TEXT, updated_at TEXT)");
}

DB::table('users')->insert(['id_user' => 1, 'nama' => 'Mahasiswa Uji']);
DB::table('mahasiswa')->insert(['nrp' => 'UJI', 'id_user' => 1]);
DB::table('topik_materi')->insert(['id_topik' => 1, 'id_materi' => 1]);
DB::table('chunk_materi')->insert([
    'id_chunk' => 1,
    'id_topik' => 1,
    'ref_chunk_nlp' => 'p0002',
    'isi_teks' => 'Tujuan bisnis adalah memperoleh laba.',
    'halaman_mulai' => 2,
    'halaman_selesai' => 2,
]);

$evidence = ['target-1' => [['chunk_id' => 'p0002', 'quote' => 'Tujuan bisnis adalah memperoleh laba.']]];
$meta = [
    'bloom' => 'C1',
    'assessed_target_ids' => ['target-1'],
    'evidence' => $evidence,
    'review' => ['layak' => true],
    'display_key' => 'A',
    'display_options' => ['Memperoleh laba', 'Membeli aset', 'Melayani pelanggan', 'Menggaji pegawai'],
    'question' => [
        'stem' => 'Apa tujuan bisnis menurut materi?',
        'explanation' => 'Tujuan bisnis adalah memperoleh laba.',
        'options' => ['Membeli aset', 'Menggaji pegawai', 'Memperoleh laba', 'Melayani pelanggan'],
        'key' => 'D',
    ],
];

Soal::create([
    'id_topik' => 1,
    'id_chunk' => 1,
    'tipe_soal' => 'pilihan_ganda',
    'level_kognitif' => 'C1',
    'pertanyaan' => $meta['question']['stem'],
    'penjelasan_jawaban' => $meta['question']['explanation'],
    'status_validasi' => 'valid',
    'is_aktif' => true,
    'versi' => 2,
    'metadata_nlp_json' => $meta,
]);

foreach ($meta['question']['options'] as $i => $teks) {
    DB::table('opsi_soal')->insert([
        'id_opsi' => 933 + $i,
        'id_soal' => 1,
        'label_opsi' => chr(65 + $i),
        'isi_opsi' => $teks,
        'is_benar' => $i === 3,
    ]);
}

// Opsi mahasiswa telah diacak. ID 935 adalah A di paket, tetapi C di bank.
$snapshot = [
    ['id_opsi' => 935, 'label_opsi' => 'A', 'isi_opsi' => 'Memperoleh laba'],
    ['id_opsi' => 933, 'label_opsi' => 'B', 'isi_opsi' => 'Membeli aset'],
    ['id_opsi' => 936, 'label_opsi' => 'C', 'isi_opsi' => 'Melayani pelanggan'],
    ['id_opsi' => 934, 'label_opsi' => 'D', 'isi_opsi' => 'Menggaji pegawai'],
];

DB::table('soal_percobaan')->insert([
    'id_soal_percobaan' => 1,
    'id_soal' => 1,
    'id_topik' => 1,
    'versi_soal_snapshot' => 2,
    'tipe_soal_snapshot' => 'pilihan_ganda',
    'pertanyaan_snapshot' => $meta['question']['stem'],
    'opsi_snapshot' => json_encode($snapshot),
    'jawaban_benar_snapshot' => 'C',
    'metadata_soal_snapshot' => json_encode(['private_item' => $meta]),
]);

$laporan = LaporanSoal::create([
    'id_soal_percobaan' => 1,
    'nrp_pelapor' => 'UJI',
    'status_laporan' => 'menunggu_admin',
    'kategori' => 'kunci_salah',
    'alasan_laporan' => 'Kunci salah.',
]);

$usulan = [
    'versi_skema' => 1,
    'id_soal' => 1,
    'versi_soal' => 2,
    'tipe_soal' => 'pilihan_ganda',
    'catatan' => 'Koreksi kunci sesuai sumber.',
    'perubahan' => ['id_opsi_benar' => 935],
    'referensi_chunk' => ['p0002'],
];

// Simulasikan kontrak respons Flask tanpa kontak API.
Http::fake([
    'http://mock.invalid/review' => Http::response([
        'status' => 'berhasil',
        'model_ai' => 'mock',
        'versi_prompt' => 'uji',
        'hasil_pemeriksaan' => 'Kunci tidak sesuai.',
        'confidence_ai' => 0.95,
        'rekomendasi_ai' => 'revise',
        'usulan_revisi' => $usulan,
    ], 200),
]);

$hasil = app(NlpClient::class)->periksaLaporan($laporan);
cek($hasil['usulan_revisi'] === $usulan, 'NlpClient mempertahankan respons revisi terstruktur');
Http::assertSent(function ($request) {
    $data = $request->data();
    return $data['soal_dilaporkan']['options'][0]['id_opsi'] === 935
        && $data['soal_terkini']['options'][0]['id_opsi'] === 933
        && $data['sumber']['chunks'][0]['ref_chunk_nlp'] === 'p0002';
});

$p = $laporan->pemeriksaan()->create($hasil + [
    'pemeriksaan_ke' => 1,
    'status_pemeriksaan' => 'berhasil',
]);

DB::table('percobaan_asesmen')->insert(['id_percobaan' => 1, 'nilai_akhir' => 75]);
DB::table('jawaban_mahasiswa')->insert(['id_jawaban' => 1, 'id_soal_percobaan' => 1, 'skor_normalisasi' => 0]);
$histori = DB::table('soal_percobaan')->first();
$jawaban = DB::table('jawaban_mahasiswa')->first();

$service = app(RevisiSoalNlp::class);
$terapkan = fn () => $service->terapkan($laporan->getKey(), $p->getKey());

cek(Soal::findOrFail(1)->dikarantina, 'Soal dilaporkan tetap dikarantina sebelum approval');
$rencana = $service->pratinjau($laporan->fresh(), $p->fresh(), Soal::with('opsi')->findOrFail(1));
cek($rencana['beda']['opsi']['sesudah'][2]['is_benar'], 'Pratinjau kunci menggunakan ID opsi 935 (C bank)');
cek(Soal::findOrFail(1)->versi === 2, 'Pratinjau tidak menulis database');

$sebagian = $usulan;
$sebagian['perubahan']['opsi'] = [
    ['id_opsi' => 933, 'isi_opsi' => 'Membeli peralatan'],
];
$p->update(['usulan_revisi' => $sebagian]);
$ujiSebagian = $service->pratinjau($laporan->fresh(), $p->fresh(), Soal::with('opsi')->findOrFail(1));
cek($ujiSebagian['opsi'][0]['isi_opsi'] === 'Membeli peralatan'
    && $ujiSebagian['opsi'][1]['isi_opsi'] === 'Menggaji pegawai'
    && $ujiSebagian['opsi'][2]['is_benar'], 'Usulan opsi parsial menjaga opsi lain');

foreach ([
    ['id_opsi_benar' => 9999],
    ['level_kognitif' => 'C6'],
    ['opsi' => [['id_opsi' => 935, 'isi_opsi' => 'Membeli aset']]],
    ['opsi' => [['id_opsi' => 935, 'isi_opsi' => ''], ['id_opsi' => 935, 'isi_opsi' => 'Laba']]],
    ['id_opsi_benar' => 936],
] as $i => $perubahan) {
    $p->update(['usulan_revisi' => array_replace($usulan, ['perubahan' => $perubahan])]);
    ditolak($terapkan, "Perubahan PG tidak valid {$i}");
}

$p->update(['usulan_revisi' => array_replace($usulan, ['versi_soal' => 1])]);
ditolak($terapkan, 'Versi usulan kedaluwarsa ditolak');
$p->update(['usulan_revisi' => array_replace($usulan, ['referensi_chunk' => ['p9999']])]);
ditolak($terapkan, 'Referensi evidence lain ditolak');
$p->update(['usulan_revisi' => $usulan, 'rekomendasi_ai' => 'needs_review']);
ditolak($terapkan, 'needs_review tidak dapat diterapkan');
$p->update(['rekomendasi_ai' => 'revise', 'usulan_revisi' => ['catatan' => 'Revisi lama']]);
ditolak($terapkan, 'Usulan lama berbentuk catatan tidak dapat diterapkan');
$p->update(['usulan_revisi' => $usulan]);

$laporanLain = LaporanSoal::create([
    'id_soal_percobaan' => 1,
    'nrp_pelapor' => 'UJI',
    'status_laporan' => 'menunggu',
]);

ditolak($terapkan, 'Laporan lain masih mengarantina soal');
$laporanLain->update(['status_laporan' => 'selesai']);

cek(Soal::findOrFail(1)->versi === 2, 'Usulan ditolak tidak mengubah versi');
$terapkan();
$soal = Soal::with('opsi')->findOrFail(1);
cek($soal->versi === 3 && $soal->is_aktif && ! $soal->dikarantina, 'Approval mengaktifkan versi baru');
cek($soal->opsi->where('is_benar', true)->pluck('id_opsi')->all() === [935], 'Kunci benar berdasarkan ID, bukan label snapshot');
cek($soal->metadata_nlp_json['question']['key'] === 'C' && $soal->metadata_nlp_json['display_key'] === 'C', 'Kunci metadata sinkron');
cek($soal->metadata_nlp_json['display_options'] === $soal->metadata_nlp_json['question']['options'], 'Opsi tampilan metadata sinkron');
cek(! isset($soal->metadata_nlp_json['review']) && $soal->metadata_nlp_json['evidence'] === $evidence, 'Audit generasi lama dipisahkan dan bukti tetap');
cek($soal->riwayatPerubahan()->first()->data_sebelum['metadata_nlp_json']['review']['layak'], 'Audit menyimpan review generasi lama');
cek($laporan->fresh()->status_laporan === 'selesai' && $p->fresh()->diterapkan_pada !== null, 'Laporan ditutup');
cek(DB::table('soal_percobaan')->first() == $histori && DB::table('jawaban_mahasiswa')->first() == $jawaban, 'Snapshot dan jawaban historis tidak berubah');
cek((float) DB::table('percobaan_asesmen')->value('nilai_akhir') === 75.0, 'Nilai lama tidak dihitung ulang');
cek(DB::table('permintaan_stok_nlp')->count() === 0, 'Approval tidak meminta generasi soal');
$terapkan();
cek($soal->fresh()->versi === 3 && $soal->riwayatPerubahan()->count() === 1 && DB::table('notifikasi')->count() === 1, 'Approval ulang idempoten');

// Uraian memakai rubrik lengkap (termasuk pemetaan ID kriteria).
$rubrik = [
    ['criterion_id' => 'R01', 'criterion' => 'Ketepatan konsep', 'weight' => 50, 'full' => 'Tepat', 'partial' => 'Sebagian tepat', 'zero' => 'Salah'],
    ['criterion_id' => 'R02', 'criterion' => 'Alasan keputusan', 'weight' => 50, 'full' => 'Relevan', 'partial' => 'Sebagian relevan', 'zero' => 'Tidak relevan'],
];

$item = [
    'bloom' => 'C5',
    'assessed_target_ids' => ['target-1'],
    'evidence' => $evidence,
    'question' => [
        'stem' => 'Evaluasi tujuan bisnis dan jelaskan alasan keputusan.',
        'explanation' => 'Alasan harus relevan.',
        'expected_answer' => 'Memperoleh laba secara bertanggung jawab.',
        'alternative_answers' => 'Alternatif yang relevan.',
        'rubric' => $rubrik,
    ],
];

$essay = Soal::create([
    'id_topik' => 1,
    'id_chunk' => 1,
    'tipe_soal' => 'uraian',
    'level_kognitif' => 'C5',
    'pertanyaan' => $item['question']['stem'],
    'penjelasan_jawaban' => $item['question']['explanation'],
    'jawaban_acuan' => $item['question']['expected_answer'],
    'alternatif_jawaban' => $item['question']['alternative_answers'],
    'rubrik_json' => $rubrik,
    'metadata_nlp_json' => ['private_item' => $item],
    'status_validasi' => 'valid',
    'is_aktif' => true,
    'versi' => 1,
]);

DB::table('soal_percobaan')->insert([
    'id_soal_percobaan' => 2,
    'id_soal' => $essay->getKey(),
    'id_topik' => 1,
    'versi_soal_snapshot' => 1,
    'tipe_soal_snapshot' => 'uraian',
    'rubrik_snapshot' => json_encode($rubrik),
]);

$laporanEssay = LaporanSoal::create([
    'id_soal_percobaan' => 2,
    'nrp_pelapor' => 'UJI',
    'status_laporan' => 'menunggu_admin',
]);

$rubrikBaru = $rubrik;
$rubrikBaru[0]['weight'] = 40;
$rubrikBaru[1]['weight'] = 60;
$rubrikBaru[1]['full'] = 'Alasan relevan dan keputusan dapat dipertanggungjawabkan.';

$usulanEssay = [
    'versi_skema' => 1,
    'id_soal' => $essay->getKey(),
    'versi_soal' => 1,
    'tipe_soal' => 'uraian',
    'catatan' => 'Perbaiki bobot dan deskriptor.',
    'perubahan' => [
        'rubrik_json' => $rubrikBaru,
        'jawaban_acuan' => 'Perolehan laba dinilai sesuai alasan dan tanggung jawab.',
    ],
    'referensi_chunk' => ['p0002'],
];

$pEssay = $laporanEssay->pemeriksaan()->create([
    'pemeriksaan_ke' => 1,
    'status_pemeriksaan' => 'berhasil',
    'rekomendasi_ai' => 'revise',
    'usulan_revisi' => $usulanEssay,
]);

$terapkanEssay = fn () => $service->terapkan($laporanEssay->getKey(), $pEssay->getKey());

$rubrikSalah = $rubrikBaru;
$rubrikSalah[0]['weight'] = 41;
$pEssay->update(['usulan_revisi' => array_replace($usulanEssay, ['perubahan' => ['rubrik_json' => $rubrikSalah]])]);
ditolak($terapkanEssay, 'Total bobot rubrik selain 100 ditolak');

$rubrikSalah = $rubrikBaru;
$rubrikSalah[0]['criterion_id'] = 'R02';
$pEssay->update(['usulan_revisi' => array_replace($usulanEssay, ['perubahan' => ['rubrik_json' => $rubrikSalah]])]);
ditolak($terapkanEssay, 'Perubahan ID kriteria ditolak');

$pEssay->update(['usulan_revisi' => $usulanEssay]);
$terapkanEssay();
$essay->refresh();
cek($essay->versi === 2 && $essay->rubrik_json === $rubrikBaru, 'Revisi rubrik uraian diterapkan');
cek($essay->metadata_nlp_json['private_item']['question']['rubric'] === $rubrikBaru, 'Rubrik metadata uraian sinkron');
cek($essay->metadata_nlp_json['private_item']['question']['expected_answer'] === $essay->jawaban_acuan, 'Jawaban acuan metadata sinkron');
cek(ValidasiSoalBank::layak($essay, true), 'Uraian hasil revisi dapat dipakai bank soal');
cek(json_decode(DB::table('soal_percobaan')->where('id_soal_percobaan', 2)->value('rubrik_snapshot'), true) === $rubrik, 'Rubrik snapshot lama tetap utuh');
Http::assertSentCount(1);

echo "SELESAI: SQLite in-memory, satu respons HTTP palsu, tanpa API asli.\n";
