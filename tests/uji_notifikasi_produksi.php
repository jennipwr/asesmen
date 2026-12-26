<?php

use App\Http\Controllers\NotifikasiController;
use App\Models\LaporanSoal;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\PeristiwaNotifikasi;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function cek(bool $hasil, string $nama): void
{
    if (! $hasil) {
        throw new RuntimeException($nama);
    }
    echo "OK: {$nama}\n";
}

DB::beginTransaction();
try {
    $admin = User::where('role', 'admin')->where('status_akun', 'aktif')->firstOrFail();
    $laporan = LaporanSoal::whereHas('pelapor.user', fn ($q) => $q->where('status_akun', 'aktif'))->firstOrFail();
    $mahasiswa = $laporan->pelapor->user;
    $service = app(PeristiwaNotifikasi::class);
    $service->laporanBaru($laporan);
    $service->laporanBaru($laporan);
    $query = $admin->notifikasi()->where('kunci_peristiwa', 'laporan:' . $laporan->getKey() . ':baru');
    cek($query->count() === 1, 'Notifikasi admin tidak ganda');
    $item = $query->firstOrFail();
    $controller = app(NotifikasiController::class);
    $request = Request::create('/notifikasi', 'POST');
    $request->setUserResolver(fn () => $admin);
    $hasil = $controller->baca($request, $item->getKey())->getData(true);
    cek($hasil['url'] === route('laporan.show', $laporan, false), 'Admin menuju detail laporan');
    cek($item->fresh()->dibaca_pada !== null, 'Status dibaca tersimpan');
    cek($controller->baca($request, $item->getKey())->getData(true)['url'] === $hasil['url'], 'Notifikasi terbaca tetap dapat dibuka');
    $request->setUserResolver(fn () => $mahasiswa);
    try {
        $controller->baca($request, $item->getKey());
        throw new RuntimeException('Akses notifikasi orang lain tidak ditolak');
    } catch (Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        cek(true, 'Notifikasi orang lain ditolak');
    }
    $milik = Notifikasi::create([
        'id_user' => $mahasiswa->getKey(),
        'id_laporan' => $laporan->getKey(),
        'pesan' => 'Uji detail laporan',
    ]);
    $detail = $controller->baca($request, $milik->getKey())->getData(true);
    cek(isset($detail['detail']) && ! isset($detail['url']), 'Mahasiswa mendapat detail aman dalam modal');
    echo "SELESAI: transaksi akan di-rollback, tanpa API.\n";
} finally {
    DB::rollBack();
}
