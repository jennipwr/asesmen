<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\PercobaanAsesmen;
use App\Models\Pertemuan;
use App\Models\PengaturanPembelajaran;
use App\Models\ProgresPertemuan;
use Illuminate\Support\Collection;

class AksesPertemuanService
{
    public function bolehAkses(Mahasiswa $mahasiswa, Pertemuan $pertemuan): bool
    {
        if ($pertemuan->status_pertemuan !== 'published') {
            return false;
        }

        $daftar = Pertemuan::where('status_pertemuan', 'published')
            ->orderBy('nomor_pertemuan')
            ->get();

        $progres = $mahasiswa->progres()
            ->with('pertemuan')
            ->get()
            ->keyBy('id_pertemuan');

        $idTerbuka = $this->idPertemuanTerbuka($mahasiswa, $daftar, $progres);

        return in_array($pertemuan->getKey(), $idTerbuka, true);
    }

    // Aturan ini digunakan baik untuk kartu maupun pemeriksaan akses route.
    private function idPertemuanTerbuka(
        Mahasiswa $mahasiswa,
        Collection $daftar,
        Collection $progres
    ): array {
        if (! PengaturanPembelajaran::kunciAktif()) {
            return $daftar->map(fn ($pertemuan) => $pertemuan->getKey())->all();
        }

        $idTerbuka = [];
        $sebelumnya = null;
        $riwayat = $mahasiswa->percobaan()
            ->whereIn('status_percobaan', ['dikerjakan', 'selesai'])
            ->select('id_pertemuan', 'status_percobaan')
            ->distinct()
            ->get();

        $pernahMulai = $riwayat->pluck('id_pertemuan')->flip();

        foreach ($daftar as $pertemuan) {
            $id = $pertemuan->getKey();
            $nomor = $pertemuan->nomor_pertemuan;
            $status = $progres->get($id);

            if (
                $sebelumnya === null
                || $status?->akses_dibuka_pada !== null
                || $pernahMulai->has($id)
                || $progres->get($sebelumnya)?->status_penguasaan === 'tuntas'
            ) {
                $idTerbuka[] = $id;
            }

            $sebelumnya = $id;
        }

        return $idTerbuka;
    }

    public function pertemuanBerikutnya(Pertemuan $pertemuan): ?Pertemuan
    {
        return Pertemuan::where('status_pertemuan', 'published')
            ->where('nomor_pertemuan', '>', $pertemuan->nomor_pertemuan)
            ->orderBy('nomor_pertemuan')
            ->first();
    }

    public function kartuPertemuan(Mahasiswa $mahasiswa): Collection
    {
        $daftar = Pertemuan::where('status_pertemuan', 'published')
            ->orderBy('nomor_pertemuan')
            ->get();

        $progres = $mahasiswa->progres()
            ->with('pertemuan')
            ->get()
            ->keyBy('id_pertemuan');

        $idTerbuka = $this->idPertemuanTerbuka($mahasiswa, $daftar, $progres);

        $aktif = $mahasiswa->percobaan()
            ->where('status_percobaan', 'dikerjakan')
            ->pluck('id_pertemuan')
            ->flip();

        // Ambil hasil terbaru berdasarkan nomor percobaan, bukan ID terbesar.
        $hasil = $mahasiswa->percobaan()
            ->where('status_percobaan', 'selesai')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('percobaan_asesmen as terbaru')
                    ->whereColumn('terbaru.nrp_mahasiswa', 'percobaan_asesmen.nrp_mahasiswa')
                    ->whereColumn('terbaru.id_pertemuan', 'percobaan_asesmen.id_pertemuan')
                    ->where('terbaru.status_percobaan', 'selesai')
                    ->whereColumn('terbaru.percobaan_ke', '>', 'percobaan_asesmen.percobaan_ke');
            })
            ->get()
            ->keyBy('id_pertemuan');

        $kartu = collect();

        foreach ($daftar as $pertemuan) {
            $idPertemuan = $pertemuan->getKey();
            $nomor = $pertemuan->nomor_pertemuan;
            $progresPertemuan = $progres->get($idPertemuan);
            $hasilTerakhir = $hasil->get($idPertemuan);

            $terbuka = in_array($idPertemuan, $idTerbuka, true);

            $status = 'terkunci';

            if ($terbuka) {
                $status = $this->statusLatihan(
                    $progresPertemuan,
                    $aktif->has($idPertemuan),
                    $hasilTerakhir
                );
            }

            $kartu->push([
                'pertemuan' => $pertemuan,
                'nomor' => $nomor,
                'terbuka' => $terbuka,
                'tuntas' => $progresPertemuan?->status_penguasaan === 'tuntas',
                'perlu_remedial' => (bool) $progresPertemuan?->perlu_remedial,
                'nilai' => $terbuka ? $hasilTerakhir?->nilai_akhir : null,
                'status' => $status,
            ]);
        }

        return $kartu;
    }

    public function statusLatihan(
        ?ProgresPertemuan $progres,
        bool $aktif,
        ?PercobaanAsesmen $hasil
    ): string {
        if ($aktif) {
            return 'berjalan';
        }

        if (
            in_array($hasil?->status_hasil, ['sementara', 'belum_dinilai'], true)
            || $progres?->status_penguasaan === 'tuntas_sementara'
        ) {
            return 'sementara';
        }

        if ((bool) $progres?->perlu_remedial) {
            return 'remedial';
        }

        if ($progres?->status_penguasaan === 'tuntas') {
            return 'tuntas';
        }

        if ($hasil !== null) {
            return 'selesai';
        }

        return 'belum_mulai';
    }
}
