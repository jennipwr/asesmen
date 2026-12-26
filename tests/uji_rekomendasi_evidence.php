<?php

require __DIR__ . '/../app/Services/RekomendasiMateriEvidence.php';
use App\Services\RekomendasiMateriEvidence as R;

function cek($aktual, $harapan, string $nama): void
{
    if ($aktual !== $harapan) {
        throw new RuntimeException('GAGAL: ' . $nama);
    }
    echo "OK: $nama\n";
}
foreach ([1, 2, 3] as $yakin) {
    cek(R::prioritas(false, false, $yakin, null), $yakin + 2, "PG salah $yakin");
    cek(R::prioritas(false, true, $yakin, null), 3 - $yakin, "PG benar $yakin");
}
cek(R::prioritas(true, null, null, 0.5), 4, 'Uraian parsial');
cek(R::prioritas(true, null, null, 1.0), 0, 'Uraian sempurna');
cek(R::prioritas(true, null, null, null), 0, 'Uraian belum dinilai');
$ref = ['start' => 0, 'end' => 5, 'quote' => 'Mater', 'pages' => [14]];
cek(R::halamanValid($ref, 'Materi', [14]), [14], 'Evidence valid');
cek(R::halamanValid(array_replace($ref, ['pages' => [15]]), 'Materi', [14]), [], 'Halaman salah');
cek(R::halamanValid(array_replace($ref, ['quote' => 'Salah']), 'Materi', [14]), [], 'Kutipan salah');
cek(R::halamanValid(array_replace($ref, ['start' => 1]), 'Materi', [14]), [], 'Offset salah');
