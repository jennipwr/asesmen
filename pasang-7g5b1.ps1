$path = 'app/Http/Controllers/LatihanController.php'
$source = Get-Content $path -Raw -Encoding UTF8
$pattern = '(?ms)^    public function lapor\(LaporSoalRequest.*?(?=^    (?:private|protected|public) function )'
$matches = [regex]::Matches($source, $pattern)
if ($matches.Count -ne 1) { throw 'Method lapor tidak ditemukan secara unik. Tidak ada perubahan.' }
$replacement = @'
    public function lapor(LaporSoalRequest $request, SoalPercobaan $soalPercobaan)
    {
        $mahasiswa = $this->milik($request, $soalPercobaan->percobaan);
        $data = $request->validated();

        $laporan = \Illuminate\Support\Facades\DB::transaction(function () use ($mahasiswa, $soalPercobaan, $data) {
            // Serialisasi laporan dari mahasiswa yang sama untuk mencegah duplikasi.
            Mahasiswa::whereKey($mahasiswa->nrp)->lockForUpdate()->firstOrFail();

            $percobaan = PercobaanAsesmen::whereKey($soalPercobaan->id_percobaan)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($percobaan->nrp_mahasiswa === $mahasiswa->nrp, 404);
            abort_unless(
                in_array($percobaan->status_percobaan, ['dikerjakan', 'selesai'], true),
                409
            );

            $laporanLama = LaporanSoal::where('nrp_pelapor', $mahasiswa->nrp)
                ->whereHas('soalPercobaan', function ($query) use ($soalPercobaan) {
                    $query->where('id_soal', $soalPercobaan->id_soal)
                        ->where('versi_soal_snapshot', $soalPercobaan->versi_soal_snapshot);
                })
                ->first();

            if ($laporanLama) {
                return $laporanLama;
            }

            return LaporanSoal::create($data + [
                'id_soal_percobaan' => $soalPercobaan->getKey(),
                'nrp_pelapor' => $mahasiswa->nrp,
                'status_laporan' => 'menunggu',
            ]);
        });

        if ($laporan->wasRecentlyCreated && config('nlp.base_url') && config('queue.default') !== 'sync') {
            PeriksaLaporanSoal::dispatch($laporan->getKey());
        }

        $pesan = $laporan->wasRecentlyCreated
            ? 'Laporan soal tersimpan. Hasil asesmen tidak berubah.'
            : 'Soal dengan versi ini sudah kamu laporkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $pesan,
                'id_laporan' => $laporan->getKey(),
                'status_laporan' => $laporan->status_laporan,
            ], $laporan->wasRecentlyCreated ? 201 : 200);
        }

        return back()->with('success', $pesan);
    }

'@
$updated = $source.Substring(0, $matches[0].Index) + $replacement + "`r`n`r`n" + $source.Substring($matches[0].Index + $matches[0].Length)
Copy-Item $path "$path.7g5b.bak" -ErrorAction Stop
[System.IO.File]::WriteAllText((Resolve-Path $path).Path, $updated, (New-Object System.Text.UTF8Encoding($false)))
php -l $path
if ($LASTEXITCODE -ne 0) { Copy-Item "$path.7g5b.bak" $path -Force; throw 'Sintaks gagal; controller dipulihkan.' }
