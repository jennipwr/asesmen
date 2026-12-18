<?php

namespace App\Http\Controllers;

use App\Models\LaporanSoal;
use Illuminate\Http\Request;

class LaporanSoalController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->string('q')->toString());
        $ringkasan = ['Total laporan' => LaporanSoal::count(),
            'Hasil AI tersedia' => LaporanSoal::whereHas('pemeriksaan', fn ($query) => $query->whereNotNull('hasil_pemeriksaan'))->count(),
            'Laporan selesai' => LaporanSoal::where('status_laporan', 'selesai')->count()];
        $daftar = LaporanSoal::with(['pelapor.user', 'soalPercobaan'])->when($q !== '', fn ($query) => $query->where(fn ($query) => $query->where('nrp_pelapor', 'like', "%$q%")
            ->orWhere('kategori', 'like', "%$q%")
            ->orWhereHas('soalPercobaan', fn ($soal) => $soal->where('pertanyaan_snapshot', 'like', "%$q%")))
        )->latest()->paginate(15)->withQueryString();

        return view('admin.laporan.index', compact('daftar', 'ringkasan', 'q'));
    }

    public function show(LaporanSoal $laporan)
    {
        $laporan->load(['pelapor.user', 'soalPercobaan.topik', 'soalPercobaan.percobaan.pertemuan',
            'pemeriksaan' => fn ($q) => $q->orderByDesc('pemeriksaan_ke'), 'pemeriksaan.perubahan']);

        return view('admin.laporan.show', compact('laporan'));
    }
}
