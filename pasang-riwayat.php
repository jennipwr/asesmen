<?php

$root = __DIR__;
$controller = $root . '/app/Http/Controllers/RiwayatController.php';
$dashboard = $root . '/resources/views/mahasiswa/dashboard.blade.php';
$source = file_get_contents($controller);
$view = file_get_contents($dashboard);
$needle = "return view('mahasiswa.riwayat', compact('riwayat', 'daftarPertemuan', 'filter', 'tanggal'));";
$replacement = <<<'CODE'
$mahasiswa = $request->user()->mahasiswa()->firstOrFail();
        $kartu = app(\App\Services\AksesPertemuanService::class)->kartuPertemuan($mahasiswa);
        $hasilFinal = $mahasiswa->percobaan()
            ->where('status_percobaan', 'selesai')
            ->where('status_hasil', 'final')
            ->whereNotNull('nilai_akhir')
            ->whereNotNull('batas_penguasaan_snapshot')
            ->whereIn('id_pertemuan', $kartu->pluck('pertemuan.id_pertemuan'))
            ->orderByDesc('percobaan_ke')
            ->orderByDesc('id_percobaan')
            ->get()
            ->unique('id_pertemuan')
            ->keyBy('id_pertemuan');

        $grafik = $kartu->map(function ($item) use ($hasilFinal) {
            $hasil = $hasilFinal->get($item['pertemuan']->getKey());

            return [
                'nomor' => $item['nomor'],
                'judul' => $item['pertemuan']->judul_pertemuan,
                'nilai' => $hasil?->nilai_akhir,
                'kkm' => $hasil?->batas_penguasaan_snapshot ?? $item['pertemuan']->batas_penguasaan,
                'jenis' => $hasil?->jenis_latihan ?? $hasil?->tipe_percobaan,
                'percobaan' => $hasil?->percobaan_ke,
            ];
        })->values();
        $adaHasilFinal = $grafik->contains(fn ($p) => $p['nilai'] !== null);
        $terbaru = $semua->sortByDesc(fn ($p) => $p->updated_at ?? $p->waktu_mulai)->first();

        return view('mahasiswa.riwayat', compact(
            'riwayat', 'daftarPertemuan', 'filter', 'tanggal', 'grafik', 'adaHasilFinal', 'terbaru'
        ));
CODE;
if (substr_count($source, $needle) !== 1) {
    exit("Controller berbeda atau patch sudah terpasang. Tidak ada perubahan.\n");
}
$start = strpos($view, '<section class="card dash-panel student-chart-panel');
$end = $start === false ? false : strpos($view, '</section>', $start);
if ($start === false || $end === false) {
    exit("Panel grafik dashboard tidak ditemukan. Tidak ada perubahan.\n");
}
$backup = sys_get_temp_dir() . '/probisa-riwayat-' . date('Ymd-His');
if (!mkdir($backup) || !copy($controller, $backup . '/RiwayatController.php') || !copy($dashboard, $backup . '/dashboard.blade.php')) {
    exit("Backup gagal. Tidak ada perubahan.\n");
}
$updated = str_replace($needle, $replacement, $source);
$updatedView = substr_replace($view, '', $start, $end + strlen('</section>') - $start);
if (file_put_contents($controller, $updated) === false || file_put_contents($dashboard, $updatedView) === false) {
    copy($backup . '/RiwayatController.php', $controller);
    copy($backup . '/dashboard.blade.php', $dashboard);
    exit("Penulisan gagal. Backup dipulihkan.\n");
}
echo "Patch terpasang. Backup: $backup\n";
