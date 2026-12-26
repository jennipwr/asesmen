<?php

// Jalankan dari root Laravel setelah mengekstrak ZIP ke root tersebut.
$path = __DIR__ . '/app/Http/Controllers/LatihanController.php';
$source = file_get_contents($path);
if ($source === false) {
    exit(1);
}

$method = <<<'PHP'
    public function aktif(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);

        $latihanAktif = $mahasiswa->percobaan()
            ->where('status_percobaan', 'dikerjakan')
            ->with('pertemuan')
            ->withCount('soalPercobaan')
            ->withCount([
                'soalPercobaan as terjawab_count' => function ($query) {
                    $query->where(function ($soal) {
                        $soal->where(function ($uraian) {
                            $uraian->where('tipe_soal_snapshot', 'uraian')
                                ->whereHas('jawaban', function ($jawaban) {
                                    $jawaban->whereRaw("TRIM(COALESCE(jawaban_teks, '')) <> ''");
                                });
                        })->orWhere(function ($pg) {
                            $pg->where('tipe_soal_snapshot', 'pilihan_ganda')
                                ->whereHas('jawaban', function ($jawaban) {
                                    $jawaban->whereNotNull('jawaban_dipilih_snapshot')
                                        ->where('jawaban_dipilih_snapshot', '<>', '')
                                        ->whereIn('tingkat_keyakinan', [1, 2, 3]);
                                });
                        });
                    });
                },
            ])
            ->latest('waktu_mulai')
            ->orderByDesc('id_percobaan')
            ->get();

        return view('mahasiswa.aktif', compact('latihanAktif'));
    }

PHP;

$pattern = '/    public function aktif\(Request \$request\)\s*\{.*?\n    \}\s*\n(?=    public function)/s';
$updated = preg_replace_callback($pattern, fn () => $method . "\n", $source, 1, $count);
if ($count !== 1 || $updated === null) {
    fwrite(STDERR, "Metode aktif tidak cocok; controller tidak diubah.\n");
    exit(1);
}
if ($updated === $source) {
    echo "Halaman aktif sudah terpasang.\n";
    exit(0);
}
$backup = tempnam(sys_get_temp_dir(), 'probisa-aktif-');
if ($backup === false || file_put_contents($backup, $source) === false) {
    exit(1);
}
if (file_put_contents($path, $updated, LOCK_EX) === false) {
    exit(1);
}
echo "Halaman aktif terpasang. Backup: {$backup}\n";
