<?php

// Patch terarah agar perubahan controller dan tampilan terbaru tetap utuh.
$root = __DIR__;
$files = [];
function ubah(string $path, string $lama, string $baru): void
{
    global $root, $files;
    $isi = $files[$path] ?? str_replace("\r\n", "\n", file_get_contents($root . '/' . $path));
    if (substr_count($isi, $lama) !== 1) {
        throw new RuntimeException('Pola tidak unik atau sudah berubah: ' . $path);
    }
    $files[$path] = str_replace($lama, $baru, $isi);
}

try {
    $controller = 'app/Http/Controllers/LatihanController.php';
    $view = 'resources/views/mahasiswa/kerjakan.blade.php';
    $js = 'public/assets/js/mahasiswa/kerjakan.js';
    $routes = 'routes/web.php';
    ubah($controller, '    public function simpan(', <<<'PHP'
    public function durasi(Request $request, PercobaanAsesmen $percobaan)
    {
        $this->milik($request, $percobaan);
        $data = $request->validate([
            'durasi_aktif_detik' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $this->simpanDurasiAktif($percobaan, (int) $data['durasi_aktif_detik'], true);

        return response()->json(['ok' => true]);
    }

    private function simpanDurasiAktif(PercobaanAsesmen $percobaan, int $detik, bool $aktifSaja): void
    {
        // Durasi bersifat informatif, bukan dasar penilaian.
        $query = \Illuminate\Support\Facades\DB::table('percobaan_asesmen')
            ->where('id_percobaan', $percobaan->getKey())
            ->where(function ($query) use ($detik) {
                $query->whereNull('durasi_aktif_detik')
                    ->orWhere('durasi_aktif_detik', '<', $detik);
            });

        if ($aktifSaja) {
            $query->where('status_percobaan', 'dikerjakan');
        }

        $query->update(['durasi_aktif_detik' => $detik]);
    }

    public function simpan(
PHP);
    ubah($controller, '        $service->prosesJawaban($mahasiswa, $percobaan, $data);', <<<'PHP'
        $durasi = $request->validate([
            'durasi_aktif_detik' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $service->prosesJawaban($mahasiswa, $percobaan, $data);

        if (isset($durasi['durasi_aktif_detik'])) {
            $this->simpanDurasiAktif($percobaan, (int) $durasi['durasi_aktif_detik'], false);
        }
PHP);
    ubah($controller, "return back()->with('success', 'Jawaban sementara tersimpan.');", "return redirect()->route('latihan.aktif')->with('success', 'Jawaban sementara tersimpan.');");
    ubah($routes, "        ->name('latihan.simpan');", <<<'PHP'
        ->name('latihan.simpan');

    Route::post('percobaan/{percobaan}/durasi', [LatihanController::class, 'durasi'])
        ->middleware('throttle:60,1')
        ->name('latihan.durasi');
PHP);
    ubah($view, '$detik = max(0, now()->timestamp - $percobaan->waktu_mulai->timestamp);', '$detik = (int) ($percobaan->durasi_aktif_detik ?? 0);');
    ubah($view, 'data-elapsed="{{ $detik }}">', <<<'BLADE'
 data-elapsed="{{ $detik }}" data-timer-url="{{ route('latihan.durasi', $percobaan) }}">
                <input type="hidden" name="durasi_aktif_detik" value="{{ $detik }}" data-timer-value>
BLADE);
    ubah($view, "'?v=20261225-essay2'", "'?v=20261226-timer1'");
    ubah($js, '    const started = Date.now();', '    // Durasi aktif disimpan berkala; waktu di luar halaman tidak dihitung.');
    $old = <<<'JS'
    function updateTimer() {
        const elapsed = Number(quiz.dataset.elapsed) + Math.floor((Date.now() - started) / 1000);
        find('[data-timer]').textContent = pad(Math.floor(elapsed / 60)) + ':' + pad(elapsed % 60);
    }
JS;
    $new = <<<'JS'
    let accumulated = Number(quiz.dataset.elapsed) * 1000;
    let started = document.hidden ? null : performance.now();
    const timerInput = find('[data-timer-value]');
    const csrf = find('input[name="_token"]').value;

    function elapsedSeconds() {
        return Math.floor((accumulated + (started === null ? 0 : performance.now() - started)) / 1000);
    }

    function updateTimer() {
        const elapsed = elapsedSeconds();
        timerInput.value = elapsed;
        const hours = Math.floor(elapsed / 3600);
        const minutes = Math.floor(elapsed / 60) % 60;
        find('[data-timer]').textContent = (hours ? pad(hours) + ':' : '')
            + pad(minutes) + ':' + pad(elapsed % 60);
    }

    function persistTimer() {
        updateTimer();
        const body = new URLSearchParams({
            _token: csrf,
            durasi_aktif_detik: timerInput.value,
        });

        fetch(quiz.dataset.timerUrl, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            body,
        }).catch(() => {});
    }

    function pauseTimer() {
        if (started !== null) {
            accumulated += performance.now() - started;
            started = null;
        }
        persistTimer();
    }

    function resumeTimer() {
        if (!document.hidden && started === null) {
            started = performance.now();
        }
        updateTimer();
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            pauseTimer();
        } else {
            resumeTimer();
        }
    });
    window.addEventListener('pagehide', pauseTimer);
    window.addEventListener('pageshow', resumeTimer);
    quiz.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) {
            updateTimer();
        }
    });
    setInterval(() => {
        if (started !== null) persistTimer();
    }, 5000);
JS;
    // Normalisasi CRLF hanya untuk JS yang akan dipatch.
    $files[$js] = str_replace("\r\n", "\n", $files[$js]);
    ubah($js, $old, $new);
    $backup = sys_get_temp_dir() . '/probisa-timer-' . date('Ymd-His');
    foreach ($files as $path => $isi) {
        $target = $backup . '/' . $path;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0777, true);
        if (!copy($root . '/' . $path, $target)) throw new RuntimeException('Backup gagal: ' . $path);
    }
    foreach ($files as $path => $isi) {
        if (file_put_contents($root . '/' . $path, $isi) === false) {
            throw new RuntimeException('Gagal menulis: ' . $path . '. Backup: ' . $backup);
        }
    }
    echo "Timer terpasang. Backup: $backup\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
