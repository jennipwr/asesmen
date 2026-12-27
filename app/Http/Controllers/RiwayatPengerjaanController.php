<?php

namespace App\Http\Controllers;

use App\Models\LaporanSoal;
use App\Models\Mahasiswa;
use App\Models\PercobaanAsesmen;
use App\Models\Pertemuan;
use App\Models\ProgresPertemuan;
use App\Services\RiwayatPengerjaanService;
use Illuminate\Http\Request;

class RiwayatPengerjaanController extends Controller
{
    public function __construct(private RiwayatPengerjaanService $riwayat)
    {
    }

    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'angkatan' => ['nullable', 'integer', 'between:1900,2100'],
            'progres' => ['nullable', 'in:belum_mulai,belum_tuntas,tuntas'],
        ]);

        $q = trim($filter['q'] ?? '');
        $angkatan = $filter['angkatan'] ?? '';
        $progres = $filter['progres'] ?? '';
        $jumlahPertemuan = Pertemuan::where('status_pertemuan', 'published')->count();

        $latihan = fn ($query) => $query->whereIn('status_percobaan', ['dikerjakan', 'selesai']);
        $selesai = fn ($query) => $query->where('status_percobaan', 'selesai');
        $tuntas = fn ($query) => $query->where('status_penguasaan', 'tuntas')
            ->whereHas('pertemuan', fn ($p) => $p->where('status_pertemuan', 'published'));

        $query = Mahasiswa::with('user')
            ->withCount([
                'percobaan as latihan_selesai_count' => $selesai,
                'progres as pertemuan_tuntas_count' => $tuntas,
            ])
            ->withMax('percobaan as terakhir_mulai', 'waktu_mulai')
            ->withMax('percobaan as terakhir_selesai', 'waktu_selesai');

        if ($q !== '') {
            $query->where(function ($cari) use ($q) {
                $cari->where('nrp', 'like', "%$q%")
                    ->orWhereHas('user', fn ($user) => $user->where('nama', 'like', "%$q%"));
            });
        }

        if ($angkatan !== '') {
            $query->where('angkatan', $angkatan);
        }

        if ($progres === 'belum_mulai') {
            $query->whereDoesntHave('percobaan', $latihan);
        } elseif ($progres === 'belum_tuntas') {
            $query->whereHas('percobaan', $latihan)
                ->whereHas('progres', $tuntas, '<', $jumlahPertemuan);
        } elseif ($progres === 'tuntas') {
            $query->whereHas('progres', $tuntas, '=', $jumlahPertemuan)
                ->whereHas('progres', $tuntas);
        }

        $daftar = $query->orderBy('nrp')->paginate(10)->withQueryString();
        $daftarAngkatan = Mahasiswa::whereNotNull('angkatan')
            ->distinct()->orderByDesc('angkatan')->pluck('angkatan');

        // Statistik keseluruhan, tidak berubah saat daftar difilter.
        $jumlahMahasiswa = Mahasiswa::count();
        $jumlahTuntas = ProgresPertemuan::query()
            ->whereHas('mahasiswa')
            ->where('status_penguasaan', 'tuntas')
            ->whereHas('pertemuan', fn ($p) => $p->where('status_pertemuan', 'published'))
            ->count();

        $kapasitas = $jumlahMahasiswa * $jumlahPertemuan;
        $statistik = [
            'peserta' => Mahasiswa::whereHas('percobaan', $latihan)->count(),
            'selesai' => PercobaanAsesmen::where('status_percobaan', 'selesai')->count(),
            'ketuntasan' => $kapasitas ? round(100 * $jumlahTuntas / $kapasitas, 1) : null,
        ];

        return view('admin.riwayat.index', compact(
            'daftar', 'daftarAngkatan', 'jumlahPertemuan',
            'statistik', 'q', 'angkatan', 'progres'
        ));
    }

    public function show(Mahasiswa $mahasiswa)
    {
        $mahasiswa->load('user');
        $data = $this->riwayat->perMahasiswa($mahasiswa);

        return view('admin.riwayat.show', ['mahasiswa' => $mahasiswa] + $data);
    }

    public function pertemuan(Request $request, Mahasiswa $mahasiswa, Pertemuan $pertemuan)
    {
        $mahasiswa->load('user');
        $tanggal = $request->validate(['tanggal' => 'nullable|in:semua,7,30,hari_ini'])['tanggal'] ?? 'semua';
        $items = $mahasiswa->percobaan()
            ->where('id_pertemuan', $pertemuan->getKey())
            ->with(['hasilTopik', 'sumber.hasilTopik'])
            ->orderBy('percobaan_ke')->get();
        $final = fn ($p) => $p->status_percobaan === 'selesai' && $p->status_hasil === 'final' && $p->nilai_akhir !== null;
        $hasil = $items->filter($final)->last();
        $progres = $mahasiswa->progres()->where('id_pertemuan', $pertemuan->getKey())->first();
        $terakhir = $items->last();
        $status = match (true) {
            !$terakhir => ['Belum mulai', 'neutral'],
            $terakhir->status_percobaan === 'dikerjakan' => ['Belum selesai', 'progress'],
            $terakhir->status_percobaan === 'selesai' && $terakhir->status_hasil !== 'final' => ['Menunggu penilaian', 'progress'],
            (bool) $progres?->perlu_remedial => ['Perlu remedial', 'remedial'],
            $progres?->status_penguasaan === 'tuntas' => ['Memenuhi ketuntasan', 'success'],
            default => ['Riwayat latihan', 'neutral'],
        };
        $batas = match ($tanggal) {
            'hari_ini' => now()->startOfDay(),
            '7', '30' => now()->subDays((int) $tanggal - 1)->startOfDay(),
            default => null,
        };
        $percobaan = $items->filter(fn ($p) => !$batas || ($p->waktu_selesai ?? $p->waktu_mulai)?->gte($batas))->values();
        $grafik = $percobaan->filter($final)->values();

        return view('admin.riwayat.pertemuan', compact('mahasiswa', 'pertemuan', 'hasil', 'status', 'percobaan', 'grafik', 'tanggal'));
    }

    public function pdf(Request $request, Mahasiswa $mahasiswa, PercobaanAsesmen $percobaan, \App\Models\Materi $materi)
    {
        abort_unless((string) $percobaan->nrp_mahasiswa === (string) $mahasiswa->nrp
            && $percobaan->status_percobaan === 'selesai'
            && $percobaan->status_hasil === 'final'
            && (string) $materi->id_pertemuan === (string) $percobaan->id_pertemuan, 404);
        $idSoal = $request->validate(['soal' => 'nullable|integer'])['soal'] ?? null;
        abort_if($idSoal && !$percobaan->soalPercobaan()->whereKey($idSoal)->exists(), 404);
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless(strtolower((string) $materi->tipe_file) === 'pdf' && $materi->path_file && $disk->exists($materi->path_file), 404);
        $path = app(\App\Services\HighlightMateriService::class)->buat($materi, $percobaan, $idSoal) ?? $disk->path($materi->path_file);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    public function ulangUraian(Mahasiswa $mahasiswa, PercobaanAsesmen $percobaan)
    {
        abort_unless($percobaan->nrp_mahasiswa === $mahasiswa->nrp
            && $percobaan->status_percobaan === 'selesai'
            && $percobaan->status_hasil === 'belum_dinilai', 404);

        try {
            \App\Jobs\NilaiUraian::antrekan($percobaan->getKey());
        } catch (\Throwable $e) {
            return back()->withErrors(['uraian' => \App\Services\NlpClient::pesan($e)]);
        }

        return back()->with('success', 'Permintaan penilaian ulang dikirim. Nilai yang sudah final tidak diubah.');
    }

    public function hasil(Mahasiswa $mahasiswa, PercobaanAsesmen $percobaan)
    {
        // Admin hanya melihat hasil yang sudah selesai dan milik mahasiswa pada URL.
        abort_unless(
            $percobaan->nrp_mahasiswa === $mahasiswa->nrp
                && $percobaan->status_percobaan === 'selesai',
            404
        );

        $mahasiswa->load('user');
        $percobaan->load([
            'pertemuan', 'hasilTopik.topik', 'sumber.hasilTopik',
            'rekomendasi.chunk.topik',
            'soalPercobaan' => fn ($query) => $query->orderBy('nomor_urut'),
            'soalPercobaan.jawaban', 'soalPercobaan.topik',
        ]);

        if ($percobaan->status_hasil === 'final') {
            $laporanSebelumnya = LaporanSoal::where('nrp_pelapor', $percobaan->nrp_mahasiswa)
                ->whereHas('soalPercobaan', function ($query) use ($percobaan) {
                    $query->whereIn('id_soal', $percobaan->soalPercobaan->pluck('id_soal'));
                })
                ->with(['soalPercobaan', 'pemeriksaan' => fn ($query) => $query->whereNotNull('keputusan_akhir')->orderByDesc('pemeriksaan_ke')])
                ->orderByDesc('id_laporan')
                ->get()
                ->groupBy(fn ($item) => $item->soalPercobaan->id_soal . ':' . $item->soalPercobaan->versi_soal_snapshot);

            $laporan = $percobaan->soalPercobaan->mapWithKeys(function ($soal) use ($laporanSebelumnya) {
                $key = $soal->id_soal . ':' . $soal->versi_soal_snapshot;

                return [$soal->getKey() => $laporanSebelumnya->get($key)?->first()];
            });
            return view('admin.riwayat.hasil-final', compact('mahasiswa', 'percobaan', 'laporan'));
        }

        $laporan = LaporanSoal::where('nrp_pelapor', $mahasiswa->nrp)
            ->whereIn('id_soal_percobaan', $percobaan->soalPercobaan->modelKeys())
            ->get()->keyBy('id_soal_percobaan');

        $data = $this->riwayat->analisisHasil($percobaan);

        return view('admin.riwayat.hasil', compact('mahasiswa', 'percobaan', 'laporan') + $data);
    }
}
