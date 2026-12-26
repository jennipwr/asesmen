<?php

$path = __DIR__ . '/resources/views/mahasiswa/hasil.blade.php';
$source = file_get_contents($path);
$include = "                @include('mahasiswa.partials.rekomendasi-evidence')";
if (str_contains($source, $include)) {
    echo "Rekomendasi sudah terpasang.\n";
    exit(0);
}
$start = '                <p class="ar-muted">Fokuskan pembelajaran pada topik berikut.</p>';
$end = '                @if ($bolehLatihan)';
$a = strpos($source, $start);
$b = $a === false ? false : strpos($source, $end, $a);
if ($a === false || $b === false || ! str_contains(substr($source, $a, $b - $a), 'Rekomendasi sementara berdasarkan topik')) {
    fwrite(STDERR, "Blok lama tidak cocok. Tidak ada perubahan.\n");
    exit(1);
}
$backup = sys_get_temp_dir() . '/probisa-hasil-' . date('Ymd-His') . '.blade.php';
if (! copy($path, $backup)) {
    exit(1);
}
if (file_put_contents($path, substr($source, 0, $a) . $include . "\n\n" . substr($source, $b)) === false) {
    exit(1);
}
echo "Rekomendasi terpasang. Backup: $backup\n";
