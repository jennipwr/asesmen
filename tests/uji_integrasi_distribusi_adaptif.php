<?php

use App\Models\Mahasiswa;
use App\Models\PercobaanAsesmen;
use App\Models\Pertemuan;
use App\Services\AksesPertemuanService;
use App\Services\DistribusiBloom;
use App\Services\DistribusiSoal;
use App\Services\MulaiLatihanService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Jangan menguji menggunakan database proyek yang sebenarnya.
config([
    'database.default' => 'uji_adaptif',
    'cache.default' => 'array',
    'nlp.base_url' => 'http://mock.invalid',
    'nlp.auto_stock_factor' => 2,
    'database.connections.uji_adaptif' => [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ],
]);

DB::purge('uji_adaptif');
if (DB::connection()->getDriverName() !== 'sqlite'
    || DB::connection()->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Database uji tidak terisolasi.');
}

Http::preventStrayRequests();

function cek($label, $aktual, $harapan): void
{
    if ($aktual !== $harapan) {
        throw new RuntimeException($label . ': ' . json_encode($aktual) . ' != ' . json_encode($harapan));
    }

    echo "OK: {$label}\n";
}

// Skema minimum untuk menguji service secara nyata tanpa MySQL dan NLP.
$tabel = [
    'mahasiswa' => 'nrp TEXT PRIMARY KEY',
    'pertemuan' => 'id_pertemuan INTEGER PRIMARY KEY, batas_penguasaan REAL, status_pertemuan TEXT, jumlah_soal_awal INTEGER',
    'materi' => 'id_materi INTEGER PRIMARY KEY, id_pertemuan INTEGER, status_materi TEXT, nlp_job_id TEXT, nlp_registry_version TEXT, status_pemrosesan TEXT',
    'topik_materi' => 'id_topik INTEGER PRIMARY KEY, id_materi INTEGER, nama_topik TEXT, urutan_topik INTEGER, kuota_soal_awal INTEGER, blueprint_bloom_json TEXT, kelayakan_bloom_json TEXT, ref_topik_nlp TEXT',
    'soal' => 'id_soal INTEGER PRIMARY KEY, id_topik INTEGER, id_chunk INTEGER, pertanyaan TEXT, tipe_soal TEXT, versi INTEGER, status_validasi TEXT, is_aktif INTEGER, level_kognitif TEXT, konsep_target TEXT, rubrik_json TEXT, jawaban_acuan TEXT, alternatif_jawaban TEXT, penjelasan_jawaban TEXT, metadata_nlp_json TEXT, subtopik TEXT, kutipan_sumber TEXT',
    'opsi_soal' => 'id_opsi INTEGER PRIMARY KEY, id_soal INTEGER, label_opsi TEXT, isi_opsi TEXT, is_benar INTEGER',
    'percobaan_asesmen' => "id_percobaan INTEGER PRIMARY KEY, id_pertemuan INTEGER, nrp_mahasiswa TEXT, id_percobaan_sumber INTEGER, percobaan_ke INTEGER, tipe_percobaan TEXT, jenis_latihan TEXT, baseline_baru INTEGER DEFAULT 0, waktu_mulai TEXT, batas_penguasaan_snapshot REAL, status_percobaan TEXT DEFAULT 'dikerjakan', status_hasil TEXT DEFAULT 'belum_dinilai', nilai_akhir REAL",
    'laporan_soal' => 'id_laporan INTEGER PRIMARY KEY, id_soal_percobaan INTEGER, status_laporan TEXT',
    'soal_percobaan' => 'id_soal_percobaan INTEGER PRIMARY KEY, id_percobaan INTEGER, id_soal INTEGER, id_topik INTEGER, nomor_urut INTEGER, versi_soal_snapshot INTEGER, pertanyaan_snapshot TEXT, tipe_soal_snapshot TEXT, opsi_snapshot TEXT, jawaban_benar_snapshot TEXT, rubrik_snapshot TEXT, jawaban_acuan_snapshot TEXT, alternatif_jawaban_snapshot TEXT, penjelasan_snapshot TEXT, metadata_soal_snapshot TEXT',
    'jawaban_mahasiswa' => 'id_jawaban INTEGER PRIMARY KEY, id_soal_percobaan INTEGER UNIQUE, jawaban_dipilih_snapshot TEXT, tingkat_keyakinan INTEGER, skor_normalisasi REAL, status_penilaian TEXT',
];

foreach ($tabel as $nama => $kolom) {
    DB::statement("CREATE TABLE {$nama} ({$kolom}, created_at TEXT, updated_at TEXT)");
}

DB::statement('CREATE TABLE kebutuhan_stok_latihan (id_topik INTEGER, level TEXT, target INTEGER, created_at TEXT, updated_at TEXT, PRIMARY KEY(id_topik, level))');

DB::table('mahasiswa')->insert(['nrp' => 'TEST']);
DB::table('pertemuan')->insert([
    'id_pertemuan' => 1,
    'batas_penguasaan' => 70,
    'status_pertemuan' => 'published',
    'jumlah_soal_awal' => 24,
]);
DB::table('materi')->insert([
    'id_materi' => 1,
    'id_pertemuan' => 1,
    'status_materi' => 'published',
    'nlp_job_id' => '11111111-1111-4111-8111-111111111111',
    'nlp_registry_version' => str_repeat('a', 64),
    'status_pemrosesan' => 'berhasil',
]);

$distribusi = new DistribusiSoal();
$bloom = new DistribusiBloom($distribusi);
$blueprint = $bloom->awal(6);

foreach (range(1, 4) as $idTopik) {
    DB::table('topik_materi')->insert([
        'id_topik' => $idTopik,
        'id_materi' => 1,
        'nama_topik' => 'Topik ' . $idTopik,
        'ref_topik_nlp' => 'T-' . $idTopik,
        'urutan_topik' => $idTopik,
        'kuota_soal_awal' => 6,
        'blueprint_bloom_json' => json_encode($blueprint),
        'kelayakan_bloom_json' => json_encode(array_fill_keys(array_keys($blueprint), 3)),
    ]);

    foreach (array_keys($blueprint) as $level) {
        $uraian = in_array($level, ['C5', 'C6'], true);

        for ($varian = 1; $varian <= 3; $varian++) {
            $idSoal = DB::table('soal')->insertGetId([
                'id_topik' => $idTopik,
                'pertanyaan' => "Topik {$idTopik}, {$level}, varian {$varian}",
                'tipe_soal' => $uraian ? 'uraian' : 'pilihan_ganda',
                'versi' => 1,
                'status_validasi' => 'valid',
                'is_aktif' => true,
                'level_kognitif' => $level,
                'konsep_target' => "{$idTopik}-{$level}",
                'rubrik_json' => $uraian ? json_encode([['criterion' => 'Konsep', 'weight' => 100, 'full' => 'Tepat', 'partial' => 'Sebagian', 'zero' => 'Salah']]) : null,
                'jawaban_acuan' => $uraian ? 'Acuan' : null,
                'alternatif_jawaban' => $uraian ? 'Alternatif' : null,
                'metadata_nlp_json' => $uraian ? json_encode([
                    'assessed_target_ids' => ['t1'],
                    'evidence' => ['t1' => [['chunk_id' => 'p1', 'quote' => 'Bukti']]],
                    'question' => [
                        'expected_answer' => 'Acuan',
                        'alternative_answers' => 'Alternatif',
                        'stem' => "Topik {$idTopik}, {$level}, varian {$varian}",
                        'rubric' => [['criterion' => 'Konsep', 'weight' => 100, 'full' => 'Tepat', 'partial' => 'Sebagian', 'zero' => 'Salah']],
                    ],
                ]) : null,
                'penjelasan_jawaban' => 'Pembahasan',
            ], 'id_soal');

            if (! $uraian) {
                foreach (['A', 'B', 'C', 'D'] as $label) {
                    DB::table('opsi_soal')->insert([
                        'id_soal' => $idSoal,
                        'label_opsi' => $label,
                        'isi_opsi' => 'Opsi ' . $label,
                        'is_benar' => $label === 'A',
                    ]);
                }
            }
        }
    }
}

// Isolasi aturan akses; yang diuji adalah pembentukan paket.
$akses = new class extends AksesPertemuanService {
    public function bolehAkses(Mahasiswa $mahasiswa, Pertemuan $pertemuan): bool
    {
        return true;
    }
};

$service = new MulaiLatihanService($distribusi, $akses, $bloom);
$mahasiswa = Mahasiswa::findOrFail('TEST');
$pertemuan = Pertemuan::findOrFail(1);

function komposisi(PercobaanAsesmen $percobaan): array
{
    $hasil = [];
    foreach ($percobaan->soalPercobaan()->get() as $soal) {
        $idTopik = $soal->id_topik;
        if (! isset($hasil[$idTopik])) {
            $hasil[$idTopik] = array_fill_keys(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'], 0);
        }

        $level = $soal->metadata_soal_snapshot['level_kognitif'];
        $hasil[$idTopik][$level]++;
    }

    ksort($hasil);

    return $hasil;
}

function selesai(PercobaanAsesmen $percobaan, callable $skor): void
{
    foreach ($percobaan->soalPercobaan()->get() as $soal) {
        $level = $soal->metadata_soal_snapshot['level_kognitif'];
        [$nilai, $keyakinan] = $skor($soal->id_topik, $level);
        $uraian = $soal->tipe_soal_snapshot === 'uraian';
        $jawabanSalah = null;

        if (! $uraian) {
            foreach ($soal->opsi_snapshot as $opsi) {
                if ($opsi['label_opsi'] !== $soal->jawaban_benar_snapshot) {
                    $jawabanSalah = $opsi['label_opsi'];
                    break;
                }
            }
        }

        $soal->jawaban()->create([
            'jawaban_dipilih_snapshot' => $uraian ? null : ($nilai == 1 ? $soal->jawaban_benar_snapshot : $jawabanSalah),
            'tingkat_keyakinan' => $uraian ? null : $keyakinan,
            'skor_normalisasi' => $nilai,
            'status_penilaian' => 'final',
        ]);
    }

    $percobaan->update([
        'status_percobaan' => 'selesai',
        'status_hasil' => 'final',
    ]);
}

$awal = $service->buatAtauLanjutkan($mahasiswa, $pertemuan);
cek('Blueprint awal 24 soal', komposisi($awal), array_fill_keys(range(1, 4), $blueprint));
cek('Resume paket aktif tidak membentuk paket baru', $service->buatAtauLanjutkan($mahasiswa, $pertemuan)->getKey(), $awal->getKey());

selesai($awal, function ($topik, $level) {
    if ($topik === 2) {
        return match ($level) {
            'C1' => [0, 3],
            'C3' => [0, 2],
            'C5' => [0.6, null],
            'C6' => [0.4, null],
            default => [1, 3],
        };
    }

    if ($topik === 3) {
        return match ($level) {
            'C1' => [1, 2],
            'C4' => [0, 3],
            default => [1, 3],
        };
    }

    if ($topik === 4) {
        return match ($level) {
            'C2' => [0, 2],
            'C4' => [0, 3],
            default => [1, 3],
        };
    }

    return [1, 3];
});

$snapshotAwal = $awal->soalPercobaan()->with('jawaban')->orderBy('id_soal_percobaan')->get()->toArray();

// Karantina langsung, termasuk ketika pemeriksaan gagal dan ada laporan lain.
$contoh = $awal->soalPercobaan()->first();
$idSoal = $contoh->id_soal;
foreach ([1, 2] as $idLaporan) {
    DB::table('laporan_soal')->insert([
        'id_laporan' => $idLaporan,
        'id_soal_percobaan' => $contoh->getKey(),
        'status_laporan' => 'menunggu',
    ]);
}
cek('Soal dilaporkan langsung dikarantina', \App\Models\Soal::tersedia()->whereKey($idSoal)->exists(), false);
DB::table('laporan_soal')->where('id_laporan', 1)->update(['status_laporan' => 'selesai']);
DB::table('laporan_soal')->where('id_laporan', 2)->update(['status_laporan' => 'gagal']);
cek('Laporan lain gagal tetap mengarantina', \App\Models\Soal::tersedia()->whereKey($idSoal)->exists(), false);
DB::table('laporan_soal')->where('id_laporan', 2)->update(['status_laporan' => 'selesai']);
cek('Semua laporan selesai membuka karantina', \App\Models\Soal::tersedia()->whereKey($idSoal)->exists(), true);
cek('Karantina tidak mengubah snapshot', $awal->soalPercobaan()->with('jawaban')->orderBy('id_soal_percobaan')->get()->toArray(), $snapshotAwal);

// Kunci bank baru tidak boleh mengubah perhitungan atas snapshot awal.
$soalPG = $awal->soalPercobaan()->where('tipe_soal_snapshot', 'pilihan_ganda')->first();
DB::table('opsi_soal')->where('id_soal', $soalPG->id_soal)->update(['is_benar' => false]);
DB::table('opsi_soal')->where('id_soal', $soalPG->id_soal)->where('label_opsi', 'B')->update(['is_benar' => true]);

// Stok C4 topik 4 kurang satu: jangan pindahkan kuota ke Bloom lain.
$bankC4 = DB::table('soal')->where('id_topik', 4)->where('level_kognitif', 'C4');
$idC4 = (clone $bankC4)->orderBy('id_soal')->pluck('id_soal');
(clone $bankC4)->whereIn('id_soal', $idC4->slice(1)->all())->update(['is_aktif' => false]);
for ($i = 0; $i < 2; $i++) {
    try {
        $service->buatAtauLanjutkan($mahasiswa, $pertemuan);
        throw new RuntimeException('Paket seharusnya menunggu stok.');
    } catch (\Illuminate\Validation\ValidationException $e) {
        cek('Tidak membuat percobaan saat stok kurang', PercobaanAsesmen::count(), 1);
    }
}
cek('Permintaan stok persisten dan tidak ganda', DB::table('kebutuhan_stok_latihan')->count(), 1);
cek('Target C4 sesuai rencana', (int) DB::table('kebutuhan_stok_latihan')->value('target'), 2);
(clone $bankC4)->update(['is_aktif' => true]);
$remedial = $service->buatAtauLanjutkan($mahasiswa, $pertemuan);
cek('Kebutuhan stok selesai dihapus', DB::table('kebutuhan_stok_latihan')->count(), 0);
$harapan = array_fill_keys(range(1, 4), $blueprint);
$harapan[1]['C1'] = 0;
$harapan[2]['C1'] = 2;
$harapan[3]['C2'] = 0;
$harapan[4]['C4'] = 2;

cek('Remedial antartopik dan Bloom', komposisi($remedial), $harapan);
cek('Jumlah soal tidak berubah', $remedial->soalPercobaan()->count(), 24);
cek('Snapshot lama tidak berubah', $awal->soalPercobaan()->with('jawaban')->orderBy('id_soal_percobaan')->get()->toArray(), $snapshotAwal);

// Semua topik remedial, kuota tetap enam, namun komposisi internal dapat berubah.
selesai($remedial, function ($topik, $level) {
    if ($topik === 1 && $level === 'C2') {
        return [0, 3];
    }

    if ($level === 'C3' || $level === 'C4') {
        return [0, 2];
    }

    if ($level === 'C5' || $level === 'C6') {
        return [0.5, null];
    }

    return [1, 3];
});

$remedial2 = $service->buatAtauLanjutkan($mahasiswa, $pertemuan);
$hasil2 = komposisi($remedial2);
cek('Semua remedial: kuota kembali ke awal', array_map('array_sum', $hasil2), array_fill_keys(range(1, 4), 6));
cek('C1 Topik A tidak muncul sebelumnya tetapi riwayatnya menjadi donor internal', $hasil2[1]['C1'], 0);
cek('C2 Topik A yang salah menerima tambahan', $hasil2[1]['C2'], 2);

// Jika seluruh hasil terbaru sempurna, mandiri harus kembali ke blueprint.
selesai($remedial2, fn ($topik, $level) => [1, 3]);
$mandiri = $service->buatAtauLanjutkan($mahasiswa, $pertemuan);
cek('Jenis mandiri tersimpan', $mandiri->jenis_latihan, 'mandiri');
cek('Mandiri kembali ke blueprint awal', komposisi($mandiri), array_fill_keys(range(1, 4), $blueprint));
cek('Tipe DB tetap adaptif (kompatibilitas)', $mandiri->tipe_percobaan, 'adaptif');

// Scheduler: target aktual yang telah terpenuhi tidak menjadi permintaan permanen.
DB::statement('CREATE TABLE job_bank_nlp (id TEXT PRIMARY KEY, id_materi INTEGER, payload TEXT, status TEXT, created_at TEXT, updated_at TEXT)');
DB::statement('CREATE TABLE permintaan_stok_nlp (id_laporan INTEGER PRIMARY KEY, id_materi INTEGER, status TEXT, job_id TEXT, catatan TEXT, created_at TEXT, updated_at TEXT)');
DB::table('permintaan_stok_nlp')->insert(['id_laporan' => 8, 'id_materi' => 1, 'status' => 'pending']);
DB::table('kebutuhan_stok_latihan')->insert(['id_topik' => 4, 'level' => 'C4', 'target' => 3]);
Http::fake([
    'http://mock.invalid/*' => function ($request) {
        throw new RuntimeException('Tidak boleh ada HTTP ketika stok cukup dan tidak ada job aktif.');
    },
]);

$artisan = $app->make(Kernel::class);
cek('Cek stok berhasil', $artisan->call('nlp:isi-stok-otomatis', ['--cek' => true]), 0);
cek('Cek stok tidak mengubah kebutuhan', DB::table('kebutuhan_stok_latihan')->count(), 1);
cek('Cek stok tidak mengubah laporan', DB::table('permintaan_stok_nlp')->value('status'), 'pending');
cek('Scheduler stok berhasil', $artisan->call('nlp:isi-stok-otomatis'), 0);
cek('Scheduler menghapus kebutuhan terpenuhi', DB::table('kebutuhan_stok_latihan')->count(), 0);
cek('Scheduler menutup laporan tanpa generasi', DB::table('permintaan_stok_nlp')->value('status'), 'done');
cek('Tidak ada job baru saat stok cukup', DB::table('job_bank_nlp')->count(), 0);
Http::assertNothingSent();

echo "Integrasi distribusi adaptif selesai.\n";
