<?php

namespace App\Http\Controllers;

use App\Models\LaporanSoal;
use App\Models\Mahasiswa;
use App\Models\Materi;
use App\Models\PercobaanAsesmen;
use App\Models\Pertemuan;
use App\Models\ProgresPertemuan;
use App\Models\Soal;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function admin()
    {
        $jumlahMahasiswa = Mahasiswa::count();
        $pertemuan = Pertemuan::where('status_pertemuan', 'published')->orderBy('nomor_pertemuan')->get();
        $selesai = PercobaanAsesmen::where('status_percobaan', 'selesai')
            ->whereIn('id_pertemuan', $pertemuan->pluck('id_pertemuan'));
        $jumlahLatihan = (clone $selesai)->count();
        $ringkasan = [
            ['Mahasiswa terdaftar', $jumlahMahasiswa, 'users', 'akun.index'],
            ['Pertemuan terbit', $pertemuan->count().' / 16', 'books', 'materi.index'],
            ['Soal siap pakai', Soal::tersedia()->count(), 'clipboard-check', 'bank.index'],
            ['Latihan selesai', $jumlahLatihan, 'chart-bar', 'riwayat.index'],
        ];

        $peserta = (clone $selesai)->select('id_pertemuan', DB::raw('COUNT(DISTINCT nrp_mahasiswa) as jumlah'))
            ->groupBy('id_pertemuan')->pluck('jumlah', 'id_pertemuan');
        $tuntas = ProgresPertemuan::where('status_penguasaan', 'tuntas')
            ->select('id_pertemuan', DB::raw('COUNT(DISTINCT nrp_mahasiswa) as jumlah'))
            ->groupBy('id_pertemuan')->pluck('jumlah', 'id_pertemuan');

        $materi = Materi::with(['pertemuan', 'generasiBank'])->latest('updated_at')->limit(4)->get();
        $laporan = LaporanSoal::select('status_laporan', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status_laporan')->pluck('jumlah', 'status_laporan');
        $perluPerhatian = $laporan->get('menunggu_admin', 0) + $laporan->get('gagal', 0);

        return view('admin.dashboard', compact('ringkasan', 'jumlahMahasiswa', 'pertemuan', 'peserta', 'tuntas', 'materi', 'laporan', 'perluPerhatian'));
    }
}
