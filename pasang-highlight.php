<?php

$root = getcwd();
$files = [];
function change(string $path, string $old, string $new): void
{
    global $root, $files;
    $text = $files[$path] ?? file_get_contents($root . '/' . $path);
    if (str_contains($text, $new)) {
        return;
    }
    if (substr_count($text, $old) !== 1) {
        throw new RuntimeException('Source tidak cocok: ' . $path);
    }
    $files[$path] = str_replace($old, $new, $text);
}
try {
    change('app/Http/Controllers/LatihanController.php',
        "return response()->file(\$disk->path(\$materi->path_file), [",
        <<<'CODE'
$path = $disk->path($materi->path_file);
        if ($request->boolean('highlight')) {
            $query = $mahasiswa->percobaan()
                ->where('id_pertemuan', $materi->id_pertemuan)
                ->where('status_percobaan', 'selesai')
                ->where('status_hasil', 'final');
            if ($request->filled('percobaan')) {
                $query->whereKey($request->query('percobaan'));
            }
            $final = $query->latest('percobaan_ke')->first();
            $path = app(\App\Services\HighlightMateriService::class)->buat($materi, $final) ?? $path;
        }

        return response()->file($path, [
CODE);
    change('resources/views/mahasiswa/partials/rekomendasi-evidence.blade.php',
        "route('latihan.pratinjau', \$materi)",
        "route('latihan.pratinjau', ['materi' => \$materi, 'highlight' => 1, 'percobaan' => \$percobaan->getKey()])");
    change('resources/views/mahasiswa/pertemuan.blade.php',
        "route('latihan.pratinjau', \$m) }}#view=FitH",
        "route('latihan.pratinjau', ['materi' => \$m, 'highlight' => 1]) }}#view=FitH");
    $backup = sys_get_temp_dir() . '/probisa-highlight-' . date('Ymd-His');
    foreach ($files as $path => $text) {
        $target = $backup . '/' . $path;
        if (! is_dir(dirname($target))) mkdir(dirname($target), 0700, true);
        copy($root . '/' . $path, $target);
    }
    foreach ($files as $path => $text) {
        file_put_contents($root . '/' . $path, $text);
    }
    echo "OK. Backup: $backup\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
