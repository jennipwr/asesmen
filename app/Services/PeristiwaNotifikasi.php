<?php

namespace App\Services;

use App\Models\LaporanSoal;
use App\Models\Materi;
use App\Models\PercobaanAsesmen;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class PeristiwaNotifikasi
{
    public function __construct(private NotifikasiService $notifikasi) {}

    private function siap(): bool
    {
        return Schema::hasTable('notifikasi')
            && Schema::hasColumn('notifikasi', 'kunci_peristiwa')
            && Schema::hasColumn('users', 'role')
            && Schema::hasColumn('users', 'status_akun');
    }

    public function admin(string $kunci, string $pesan, ?int $laporan = null): void
    {
        if (! $this->siap()) {
            return;
        }

        User::where('role', 'admin')->where('status_akun', 'aktif')
            ->eachById(fn ($user) => $this->notifikasi->kirim($user->id_user, $kunci, $pesan, $laporan), 100, 'id_user');
    }

    public function laporanBaru(LaporanSoal $laporan): void
    {
        $id = $laporan->getKey();
        $this->admin("laporan:{$id}:baru", "Laporan soal #{$id} baru diterima.", $id);
    }

    public function laporanBerubah(LaporanSoal $laporan): void
    {
        if (! $laporan->wasChanged('status_laporan') || ! $this->siap()) {
            return;
        }

        $status = $laporan->status_laporan;
        if (! in_array($status, ['menunggu_admin', 'gagal', 'selesai'], true)) {
            return;
        }

        $id = $laporan->getKey();
        $ke = (int) $laporan->pemeriksaan()->max('pemeriksaan_ke');
        $pesan = match ($status) {
            'menunggu_admin' => "Pemeriksaan laporan soal #{$id} selesai. Keputusan admin diperlukan.",
            'gagal' => "Pemeriksaan laporan soal #{$id} gagal. Periksa dan ulangi bila perlu.",
            default => "Laporan soal #{$id} telah selesai.",
        };
        $this->admin("laporan:{$id}:{$ke}:{$status}", $pesan, $id);
    }

    public function materiTerbit(Materi $materi): void
    {
        if (! $this->siap() || $materi->status_materi !== 'published'
            || ! $materi->wasChanged('status_materi')) {
            return;
        }

        User::where('role', 'mahasiswa')->where('status_akun', 'aktif')
            ->eachById(function ($user) use ($materi) {
                $this->notifikasi->kirim($user->id_user, 'materi:' . $materi->getKey() . ':terbit', 'Materi baru telah dipublikasikan.');
            }, 100, 'id_user');
    }

    public function hasilFinal(PercobaanAsesmen $percobaan): void
    {
        if (! $this->siap() || ! $percobaan->wasChanged('status_hasil')
            || $percobaan->status_hasil !== 'final' || $percobaan->status_percobaan !== 'selesai') {
            return;
        }

        $user = $percobaan->mahasiswa?->user;
        if ($user && $user->role === 'mahasiswa' && $user->status_akun === 'aktif') {
            $this->notifikasi->kirim($user->id_user, 'hasil:' . $percobaan->getKey() . ':final', 'Penilaian latihan telah selesai. Hasil asesmen tersedia.');
        }
    }

    public function stokPerluPerhatian(int $materi, ?string $job = null): void
    {
        // Satu pemberitahuan per job, atau per materi jika belum ada job.
        $identitas = $job ?? '0';
        $this->admin(
            "bank:{$materi}:{$identitas}:attention",
            'Pengisian stok bank soal memerlukan perhatian. Periksa status materi dan pekerjaan NLP.'
        );
    }

    public function bankDraftSelesai(int $materi, string $job, int $kurang): void
    {
        $pesan = $kurang === 0
            ? 'Pembentukan bank soal selesai. Seluruh target bank soal terpenuhi.'
            : "Pembentukan bank soal selesai sebagian. Masih kurang {$kurang} soal dari target. Periksa materi untuk melanjutkan jika diperlukan.";

        $this->admin("bank:{$materi}:{$job}:completed", $pesan);
    }

    public function bank(int $materi, string $job, string $status): void
    {
        if (! in_array($status, ['completed', 'failed', 'paused'], true)) {
            return;
        }

        $pesan = match ($status) {
            'completed' => 'Pekerjaan generasi bank soal selesai. Periksa hasil dan kecukupan stok.',
            'failed' => 'Generasi bank soal gagal. Periksa status pekerjaan NLP.',
            'paused' => 'Generasi bank soal dijeda. Periksa status pekerjaan NLP.',
        };
        $this->admin("bank:{$materi}:{$job}:{$status}", $pesan);
    }
}
