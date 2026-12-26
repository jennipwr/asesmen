<?php

require __DIR__ . '/../app/Services/DistribusiSoal.php';
require __DIR__ . '/../app/Services/DistribusiBloom.php';

use App\Services\DistribusiSoal;
use App\Services\DistribusiBloom;

$d = new DistribusiSoal();
$b = new DistribusiBloom($d);

function cek(string $label, $aktual, $harapan): void
{
    if ($aktual !== $harapan) {
        throw new RuntimeException($label . ': ' . json_encode($aktual) . ' != ' . json_encode($harapan));
    }

    echo "OK: {$label}\n";
}

function pg(DistribusiSoal $d, bool $benar, int $keyakinan = 3): array
{
    return $d->ringkasanTopik([
        ['benar' => $benar, 'keyakinan' => $keyakinan],
    ]);
}

function uraian(DistribusiSoal $d, float $skor): array
{
    return $d->ringkasanTopik([], [$skor]);
}

$awal = $b->awal(6);
$stok = array_fill_keys(array_keys($awal), 4);
$sempurna = [
    'C1' => pg($d, true),
    'C2' => pg($d, true),
    'C3' => pg($d, true),
    'C4' => pg($d, true),
    'C5' => uraian($d, 1),
    'C6' => uraian($d, 1),
];

cek('Blueprint 7 soal', $b->awal(7), [
    'C1' => 1,
    'C2' => 1,
    'C3' => 2,
    'C4' => 1,
    'C5' => 1,
    'C6' => 1,
]);

cek('Validasi blueprint', $b->validasi($awal, 6), true);
cek('Validasi jumlah salah', $b->validasi($awal, 7), false);

// Donor sempurna: C1 keluar, seluruh topik tetap terwakili.
$harapan = $awal;
$harapan['C1'] = 0;
cek('Donor 6 menjadi 5', $b->adaptif($awal, 5, $sempurna, $stok, 'penguatan'), $harapan);

// Remedial: C1 dan C3 sama-sama salah, CBM C1 lebih besar.
$profil = $sempurna;
$profil['C1'] = pg($d, false, 3);
$profil['C3'] = pg($d, false, 2);
$profil['C5'] = uraian($d, 0.6);
$profil['C6'] = uraian($d, 0.4);

$harapan = $awal;
$harapan['C1']++;
cek('Penerima remedial 6 menjadi 7', $b->adaptif($awal, 7, $profil, $stok, 'remedial'), $harapan);

// Kuota tetap: C2 sempurna mendonasi ke C1 yang membutuhkan.
$harapan['C2']--;
cek('Redistribusi internal remedial', $b->adaptif($awal, 6, $profil, $stok, 'remedial'), $harapan);

// Dua kebutuhan sama: jika stok C1 sudah penuh, berikan ke C3.
$stokTerbatas = $stok;
$stokTerbatas['C1'] = 1;
$harapan = $awal;
$harapan['C3']++;
cek('Stok penerima prioritas habis', $b->adaptif($awal, 7, $profil, $stokTerbatas, 'remedial'), $harapan);

// Penambahan melebihi jawaban bermasalah tidak boleh dipaksakan.
$profilPenguatan = $sempurna;
$profilPenguatan['C5'] = uraian($d, 0.4);
$profilPenguatan['C2'] = pg($d, true, 2);
$profilPenguatan['C3'] = pg($d, true, 1);
$profilPenguatan['C6'] = uraian($d, 0.9);

$harapan = $awal;
$harapan['C5']++;
cek('Penguatan mengutamakan uraian 40%', $b->adaptif($awal, 7, $profilPenguatan, $stok, 'penguatan'), $harapan);

$harapan['C1']--;
cek('Redistribusi internal penguatan PG ke uraian', $b->adaptif(
    $awal,
    6,
    $profilPenguatan,
    $stok,
    'penguatan'
), $harapan);

$harapan = $awal;
$harapan['C1'] = 0;
cek('Donor tidak sekaligus melakukan redistribusi internal', $b->adaptif(
    $awal,
    5,
    $profilPenguatan,
    $stok,
    'penguatan'
), $harapan);

// Penguatan semua positif: internal tidak memindahkan kuota.
$semuaButuh = [
    'C1' => pg($d, true, 2),
    'C2' => pg($d, true, 1),
    'C3' => pg($d, false, 1),
    'C4' => pg($d, true, 2),
    'C5' => uraian($d, 0.9),
    'C6' => uraian($d, 0.8),
];

cek('Semua Bloom membutuhkan penguatan', $b->adaptif($awal, 6, $semuaButuh, $stok, 'penguatan'), $awal);

// Namun pada donasi antartopik STA, donor relatif mengambil kebutuhan terkecil.
$harapan = $awal;
$harapan['C5']--;
cek('Donor relatif antartopik', $b->adaptif($awal, 5, $semuaButuh, $stok, 'penguatan'), $harapan);

$semuaLemah = [
    'C1' => pg($d, false),
    'C2' => pg($d, false),
    'C3' => pg($d, false),
    'C4' => pg($d, false),
    'C5' => uraian($d, 0),
    'C6' => uraian($d, 0),
];

cek('Semua Bloom remedial dan bobot sama', $b->adaptif($awal, 6, $semuaLemah, $stok, 'remedial'), $awal);
cek('Semua Bloom sempurna', $b->adaptif($awal, 6, $sempurna, $stok, 'penguatan'), $awal);
cek('Belum pernah diuji bukan kandidat donor', $b->adaptif($awal, 6, [], $stok, 'penguatan'), $awal);

// Level C4 tidak didukung oleh blueprint meskipun bank memiliki data C4.
$awalTerbatas = $awal;
$awalTerbatas['C4'] = 0;
$awalTerbatas['C2'] = 2;
$profilTerbatas = $sempurna;
$profilTerbatas['C4'] = pg($d, false);
$profilTerbatas['C5'] = uraian($d, 0.5);
$harapan = $awalTerbatas;
$harapan['C5']++;
cek('C4 tidak didukung materi', $b->adaptif(
    $awalTerbatas,
    7,
    $profilTerbatas,
    $stok,
    'penguatan'
), $harapan);

// Jika hanya satu PG, jangan hilangkan tipe pilihan ganda.
$awalTipe = ['C1' => 1, 'C2' => 0, 'C3' => 0, 'C4' => 0, 'C5' => 3, 'C6' => 2];
$harapan = $awalTipe;
$harapan['C5']--;
cek('Minimal satu PG', $b->adaptif($awalTipe, 5, $sempurna, $stok, 'penguatan'), $harapan);

// Tidak ada stok tambahan: fallback ke komposisi awal.
cek('Penerima internal penuh', $b->adaptif($awal, 6, $profil, $awal, 'remedial'), $awal);

// Hanya satu slot keluar meskipun ada tambahan kuota dan kebutuhan lain.
$awal7 = $b->awal(7);
$harapan = $awal7;
$harapan['C1']++;
cek('Penerima mempertahankan kuota blueprint selain tambahan', $b->adaptif(
    $awal7,
    8,
    $profil,
    $stok,
    'remedial'
), $harapan);

// Uji rata-rata per Bloom bila satu level memiliki beberapa soal.
$campuran = $d->ringkasanTopik([
    ['benar' => true, 'keyakinan' => 3],
    ['benar' => false, 'keyakinan' => 3],
]);
cek('Rata-rata mastery Bloom', $campuran['mastery'], 50.0);
cek('Rata-rata penguatan Bloom', $campuran['prioritas_penguatan'], 0.5);
cek('Jumlah tambahan dibatasi jawaban bermasalah', $campuran['jumlah_bermasalah_total'], 1);

$pilihan = $b->pilihanKuota($awal, $profil, $awal, 'remedial', 3);
cek('Pemeriksaan stok sebelum donasi', max(array_keys($pilihan)), 6);

try {
    $b->adaptif($awal, 8, ['C5' => uraian($d, 0.5)], $stok, 'penguatan');
    throw new RuntimeException('Tambahan lebih dari batas seharusnya ditolak.');
} catch (InvalidArgumentException $e) {
    echo "OK: batas tambahan per Bloom\n";
}

try {
    $b->adaptif($awal, 4, $sempurna, $stok, 'penguatan');
    throw new RuntimeException('Donasi lebih dari satu seharusnya ditolak.');
} catch (InvalidArgumentException $e) {
    echo "OK: batas satu donasi\n";
}

// C1 benar tetapi ragu; C2 benar yakin adalah donor yang lebih tepat.
$profilSeri = [
    'C1' => pg($d, true, 1),
    'C2' => pg($d, true, 3),
    'C3' => pg($d, false, 3),
];
$harapan = $awal;
$harapan['C2']--;
$harapan['C3']++;
cek('Donor internal remedial mempertimbangkan CBM', $b->adaptif(
    $awal, 6, $profilSeri, $stok, 'remedial'
), $harapan);

// Rencana kebutuhan tetap sama walaupun stok fisik belum tersedia.
$kapasitasRencana = array_fill_keys(array_keys($awal), 9);
$harapan = $awal;
$harapan['C2']--;
$harapan['C3']++;
cek('Rencana tidak dipengaruhi stok fisik', $b->adaptif(
    $awal, 6, $profilSeri, $kapasitasRencana, 'remedial'
), $harapan);

// Kapasitas materi membatasi kuota walaupun bank dapat memiliki soal tambahan.
$batas = $b->batasRencana($awal, $awal, 9);
cek('Tidak ada tambahan jika semua kandidat penuh', max(array_keys(
    $b->pilihanKuota($awal, $profilSeri, $batas, 'remedial', 3)
)), 6);

$kapasitasRencana['C3'] = 1;
$batas = $b->batasRencana($awal, $kapasitasRencana, 9);
cek('Bloom prioritas sudah mencapai kapasitas', $b->adaptif(
    $awal, 6, $profilSeri, $batas, 'remedial'
), $awal);

echo "Semua uji distribusi Bloom berhasil.\n";
