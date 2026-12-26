<?php

use App\Http\Controllers\NotifikasiController;
use App\Models\LaporanSoal;
use App\Models\Materi;
use App\Models\PercobaanAsesmen;
use App\Models\User;
use App\Services\AksesPertemuanService;
use App\Services\PeristiwaNotifikasi;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
Http::preventStrayRequests();
Queue::fake();

function cek(bool $hasil, string $nama): void
{
    if (! $hasil) {
        throw new RuntimeException('GAGAL: ' . $nama);
    }
    echo "OK: {$nama}\n";
}

function tujuan(User $user, string $kunci): array
{
    $query = $user->notifikasi()->where('kunci_peristiwa', $kunci);
    cek($query->count() === 1, 'Tepat satu notifikasi: ' . $kunci);
    $request = Request::create('/notifikasi', 'POST');
    $request->setUserResolver(fn () => $user);

    return app(NotifikasiController::class)->baca($request, $query->firstOrFail()->getKey())->getData(true);
}

DB::beginTransaction();
try {
    $admin = User::where('role', 'admin')->where('status_akun', 'aktif')->firstOrFail();
    $laporan = LaporanSoal::whereHas('pelapor.user', fn ($q) => $q->where('status_akun', 'aktif'))->firstOrFail();
    $materi = Materi::where('status_materi', 'published')->whereHas('pertemuan')->firstOrFail();
    $hasil = PercobaanAsesmen::where('status_hasil', 'final')->where('status_percobaan', 'selesai')
        ->whereHas('mahasiswa.user', fn ($q) => $q->where('status_akun', 'aktif'))->firstOrFail();
    $mahasiswa = $hasil->mahasiswa->user;
    $service = app(PeristiwaNotifikasi::class);
    $id = $laporan->getKey();
    $ke = (int) $laporan->pemeriksaan()->max('pemeriksaan_ke');

    // Perubahan model nyata, tetapi seluruh perubahan database di-rollback.
    foreach (['menunggu_admin', 'gagal', 'selesai'] as $status) {
        $kunci = "laporan:{$id}:{$ke}:{$status}";
        DB::table('notifikasi')->where('kunci_peristiwa', $kunci)->delete();
        $laporan->updateQuietly(['status_laporan' => 'diproses']);
        $laporan->update(['status_laporan' => $status]);
        $service->laporanBerubah($laporan);
        cek(tujuan($admin, $kunci)['url'] === route('laporan.show', $laporan, false), 'Navigasi laporan ' . $status);
    }

    $idMateri = $materi->getKey();
    $kunci = "materi:{$idMateri}:terbit";
    DB::table('notifikasi')->where('kunci_peristiwa', $kunci)->delete();
    $materi->updateQuietly(['status_materi' => 'draft']);
    $materi->update(['status_materi' => 'published']);
    $service->materiTerbit($materi);
    $data = tujuan($mahasiswa, $kunci);
    $boleh = app(AksesPertemuanService::class)->bolehAkses($mahasiswa->mahasiswa, $materi->pertemuan);
    cek($boleh ? ($data['url'] ?? null) === route('latihan.detail', $materi->pertemuan, false) : isset($data['detail']) && ! isset($data['url']), 'Publikasi materi mengikuti hak akses');
    cek(! $admin->notifikasi()->where('kunci_peristiwa', $kunci)->exists(), 'Publikasi tidak dikirim ke admin');

    $kunci = 'hasil:' . $hasil->getKey() . ':final';
    DB::table('notifikasi')->where('kunci_peristiwa', $kunci)->delete();
    $hasil->updateQuietly(['status_hasil' => 'belum_dinilai']);
    $hasil->update(['status_hasil' => 'final']);
    $service->hasilFinal($hasil);
    cek(tujuan($mahasiswa, $kunci)['url'] === route('latihan.hasil', $hasil, false), 'Navigasi hasil final');
    cek(DB::table('notifikasi')->where('kunci_peristiwa', $kunci)->where('id_user', '!=', $mahasiswa->getKey())->doesntExist(), 'Hasil final hanya untuk pemilik');

    $job = (string) Str::uuid();
    foreach (['completed', 'failed', 'paused'] as $status) {
        $service->bank($idMateri, $job, $status);
        $service->bank($idMateri, $job, $status);
        cek(tujuan($admin, "bank:{$idMateri}:{$job}:{$status}")['url'] === route('materi.show', $materi, false), 'Navigasi bank ' . $status);
    }
    foreach ([$job, null] as $identitas) {
        $kunci = "bank:{$idMateri}:" . ($identitas ?? '0') . ':attention';
        DB::table('notifikasi')->where('kunci_peristiwa', $kunci)->delete();
        $service->stokPerluPerhatian($idMateri, $identitas);
        $service->stokPerluPerhatian($idMateri, $identitas);
        cek(tujuan($admin, $kunci)['url'] === route('materi.show', $materi, false), 'Navigasi stok perlu perhatian');
    }
    echo "SELESAI: simulasi observer dan service, tanpa API.\n";
} finally {
    DB::rollBack();
    echo "Rollback selesai.\n";
}
