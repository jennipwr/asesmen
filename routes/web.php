<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\BankSoalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanSoalController;
use App\Http\Controllers\LatihanController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\MateriDemoController;
use App\Http\Controllers\PengaturanLatihanController;
use App\Http\Controllers\RiwayatPengerjaanController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route(auth()->user()->dashboardRoute()) : redirect()->route('login'));

// ROUTE UNTUK ADMIN
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'admin'])
        ->name('admin.dashboard');

    Route::post('mahasiswa/impor', [AkunController::class, 'impor'])
        ->name('akun.impor');

    Route::resource('mahasiswa', AkunController::class)->parameters(['mahasiswa' => 'mahasiswa'])
    ->names(['index' => 'akun.index', 
            'create' => 'akun.create', 
            'store' => 'akun.store', 
            'show' => 'akun.show', 
            'edit' => 'akun.edit', 
            'update' => 'akun.update'])
    ->except('destroy');

    Route::post('akun/cek', [AkunController::class, 'cek'])
        ->name('akun.cek');

    Route::post('akun/impor/cek', [AkunController::class, 'cekImpor'])
        ->name('akun.impor.cek');

    Route::delete('akun/{mahasiswa}', [AkunController::class, 'destroy'])
        ->name('akun.destroy');

    Route::get('materi', [MateriController::class, 'index'])
        ->name('materi.index');

    Route::patch('materi/akses-global', [PengaturanLatihanController::class, 'simpanAksesGlobal'])
        ->name('materi.akses-global');

    Route::get('materi/tambah', [MateriController::class, 'create'])
        ->name('materi.create');

    Route::post('materi/demo/ekstraksi', [MateriDemoController::class, 'ekstraksi'])
        ->name('materi.demo.ekstraksi');

    Route::post('materi/demo/blueprint', [MateriDemoController::class, 'blueprint'])->name('materi.demo.blueprint');
    Route::post('materi/demo/pantau', [MateriDemoController::class, 'pantau'])->name('materi.demo.pantau');

    Route::post('materi/demo/buang', [MateriDemoController::class, 'buang'])
        ->name('materi.demo.buang');

    Route::post('materi/demo/bank', [MateriDemoController::class, 'mulai'])
        ->name('materi.demo.mulai');

    Route::get('materi/{materi}/demo/status', [MateriDemoController::class, 'status'])
        ->name('materi.demo.status');

    Route::post('materi/{materi}/demo/ulang', [MateriDemoController::class, 'ulang'])
        ->name('materi.demo.ulang');

    Route::post('materi/{materi}/bank-nlp', \App\Http\Controllers\BankNlpController::class)->name('materi.bank-nlp');

    Route::post('materi/{materi}/rekomendasi-bloom', [PengaturanLatihanController::class, 'rekomendasi'])->name('materi.bloom.rekomendasi');

    Route::patch('materi/{materi}/pengaturan-latihan', PengaturanLatihanController::class)
        ->name('materi.pengaturan');

    Route::post('materi', [MateriController::class, 'store'])
        ->name('materi.store');

    Route::get('materi/{materi}', [MateriController::class, 'show'])
        ->name('materi.show');

    Route::delete('materi/{materi}', [MateriController::class, 'destroy'])
        ->name('materi.destroy');

    Route::post('materi/{materi}/proses', [MateriController::class, 'proses'])
        ->name('materi.proses');

    Route::post('materi/{materi}/generasi', [MateriController::class, 'generasi'])
        ->name('materi.generasi');

    Route::put('materi/{materi}/bank', [MateriController::class, 'simpanBank'])
        ->name('materi.bank');

    Route::get('bank-soal', [BankSoalController::class, 'index'])
        ->name('bank.index');

    Route::get('bank-soal/pertemuan/{pertemuan}', [BankSoalController::class, 'pertemuan'])
        ->name('bank.pertemuan');

    Route::delete('bank-soal/pertemuan/{pertemuan}', [BankSoalController::class, 'hapusPertemuan'])
        ->name('bank.pertemuan.destroy');

    Route::get('bank-soal/topik/{topik}', [BankSoalController::class, 'topik'])
        ->name('bank.topik');

    Route::get('bank-soal/soal/{soal}', [BankSoalController::class, 'show'])
        ->name('bank.show');

    Route::get('bank-soal/soal/{soal}/edit', [BankSoalController::class, 'edit'])
        ->name('bank.edit');

    Route::put('bank-soal/soal/{soal}', [BankSoalController::class, 'update'])
        ->name('bank.update');

    Route::patch('bank-soal/soal/{soal}/status', [BankSoalController::class, 'status'])
        ->name('bank.status');

    Route::delete('bank-soal/soal/{soal}', [BankSoalController::class, 'destroy'])
        ->name('bank.destroy');

    Route::get('riwayat-pengerjaan', [RiwayatPengerjaanController::class, 'index'])
        ->name('riwayat.index');

    Route::get('riwayat-pengerjaan/{mahasiswa}', [RiwayatPengerjaanController::class, 'show'])
        ->name('riwayat.show');

    Route::get('riwayat-pengerjaan/{mahasiswa}/hasil/{percobaan}', [RiwayatPengerjaanController::class, 'hasil'])
        ->name('riwayat.hasil');
    Route::post('riwayat-pengerjaan/{mahasiswa}/hasil/{percobaan}/ulang-uraian', [RiwayatPengerjaanController::class, 'ulangUraian'])
        ->middleware('throttle:5,1')
        ->name('riwayat.ulang-uraian');

    Route::get('laporan-soal', [LaporanSoalController::class, 'index'])
        ->name('laporan.index');
        
    Route::get('laporan-soal/{laporan}', [LaporanSoalController::class, 'show'])
        ->name('laporan.show');
    Route::post('laporan-soal/{laporan}/keputusan', [LaporanSoalController::class, 'putuskan'])
        ->name('laporan.putuskan');
    Route::post('laporan-soal/{laporan}/ulang', [LaporanSoalController::class, 'ulang'])
        ->middleware('throttle:5,1')
        ->name('laporan.ulang');
});

Route::middleware(['auth', 'mahasiswa'])->prefix('mahasiswa')->group(function () {
    Route::get('dashboard', [LatihanController::class, 'dashboard'])
        ->name('mahasiswa.dashboard');

    Route::get('latihan', [LatihanController::class, 'index'])
        ->name('latihan.index');

    Route::get('latihan/aktif', [LatihanController::class, 'aktif'])
        ->name('latihan.aktif');

    Route::get('latihan/riwayat', [\App\Http\Controllers\RiwayatController::class, 'index'])
        ->name('latihan.riwayat');

    Route::get('latihan/riwayat/{pertemuan}', [\App\Http\Controllers\RiwayatController::class, 'show'])
        ->name('latihan.riwayat.detail');

    Route::get('pertemuan/{pertemuan}', [LatihanController::class, 'detail'])
        ->name('latihan.detail');

    Route::post('pertemuan/{pertemuan}/mulai', [LatihanController::class, 'mulai'])
        ->name('latihan.mulai');

    Route::get('percobaan/{percobaan}', [LatihanController::class, 'kerjakan'])
        ->name('latihan.kerjakan');

    Route::post('percobaan/{percobaan}', [LatihanController::class, 'simpan'])
        ->name('latihan.simpan');

    Route::get('materi/{materi}/unduh', [LatihanController::class, 'unduh'])
        ->name('latihan.unduh');

    Route::get('materi/{materi}/pratinjau', [LatihanController::class, 'pratinjau'])
        ->name('latihan.pratinjau');

    Route::post('soal-percobaan/{soalPercobaan}/lapor', [LatihanController::class, 'lapor'])
        ->name('latihan.lapor');

    Route::get('percobaan/{percobaan}/hasil', [LatihanController::class, 'hasil'])
        ->name('latihan.hasil');
});
require __DIR__.'/auth.php';

Route::middleware('auth')->prefix('notifikasi')->group(function () {
    Route::get('/', [\App\Http\Controllers\NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/baca-semua', [\App\Http\Controllers\NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('/{id}/baca', [\App\Http\Controllers\NotifikasiController::class, 'baca'])->whereNumber('id')->name('notifikasi.baca');
});
