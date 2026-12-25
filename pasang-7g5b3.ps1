$ErrorActionPreference = 'Stop'
$path = 'app/Http/Controllers/LatihanController.php'
$source = Get-Content $path -Raw -Encoding UTF8
$pattern = '(?m)^        \$laporan = LaporanSoal::where\(''nrp_pelapor'', \$percobaan->nrp_mahasiswa\)\s*->whereIn\(''id_soal_percobaan'', \$percobaan->soalPercobaan->modelKeys\(\)\)\s*->get\(\)\s*->keyBy\(''id_soal_percobaan''\);'
$matches = [regex]::Matches($source, $pattern)
if ($matches.Count -ne 1) {
    throw 'Blok laporan pada hasil tidak ditemukan secara unik. Controller tidak diubah.'
}

$replacement = @'
        // Cocokkan laporan berdasarkan soal dan versi, termasuk percobaan sebelumnya.
        $laporanSebelumnya = LaporanSoal::where('nrp_pelapor', $percobaan->nrp_mahasiswa)
            ->whereHas('soalPercobaan', function ($query) use ($percobaan) {
                $query->whereIn('id_soal', $percobaan->soalPercobaan->pluck('id_soal'));
            })
            ->with('soalPercobaan')
            ->orderByDesc('id_laporan')
            ->get()
            ->groupBy(fn ($item) => $item->soalPercobaan->id_soal . ':' . $item->soalPercobaan->versi_soal_snapshot);

        $laporan = $percobaan->soalPercobaan->mapWithKeys(function ($soal) use ($laporanSebelumnya) {
            $key = $soal->id_soal . ':' . $soal->versi_soal_snapshot;

            return [$soal->getKey() => $laporanSebelumnya->get($key)?->first()];
        });
'@

$match = $matches[0]
$updated = $source.Substring(0, $match.Index) + $replacement + $source.Substring($match.Index + $match.Length)
Copy-Item $path "$path.7g5b3.bak"
[System.IO.File]::WriteAllText((Resolve-Path $path).Path, $updated, (New-Object System.Text.UTF8Encoding($false)))
php -l $path
if ($LASTEXITCODE -ne 0) {
    Copy-Item "$path.7g5b3.bak" $path -Force
    throw 'Sintaks gagal; controller dipulihkan.'
}
