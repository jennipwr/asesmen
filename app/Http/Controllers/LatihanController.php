<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporSoalRequest;
use App\Http\Requests\SimpanLatihanRequest;
use App\Jobs\PeriksaLaporanSoal;
use App\Models\LaporanSoal;
use App\Models\Mahasiswa;
use App\Models\Materi;
use App\Models\PercobaanAsesmen;
use App\Models\Pertemuan;
use App\Models\SoalPercobaan;
use App\Models\TopikMateri;
use App\Services\AksesPertemuanService;
use App\Services\MulaiLatihanService;
use App\Services\PenilaianLatihanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LatihanController extends Controller
{
    public function __construct(private AksesPertemuanService $akses)
    {
    }

    public function dashboard(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);
        $kartu = $this->akses->kartuPertemuan($mahasiswa);

        $percobaan = $mahasiswa->percobaan()
            ->whereHas('pertemuan', fn ($query) => $query->where('status_pertemuan', 'published'));
        $ringkasan = [
            'total' => $kartu->count(),
            'terbuka' => $kartu->where('terbuka', true)->count(),
            'tuntas' => $kartu
                ->where('terbuka', true)
                ->where('tuntas', true)
                ->count(),
            'remedial' => $kartu
                ->where('terbuka', true)
                ->where('perlu_remedial', true)
                ->count(),
            'riwayat' => (clone $percobaan)->count(),
        ];

        $aktivitas = (clone $percobaan)
            ->with('pertemuan')
            ->orderByRaw('COALESCE(updated_at, waktu_mulai) DESC')
            ->latest('waktu_mulai')
            ->orderByDesc('id_percobaan')
            ->limit(3)->get();
        $terbaru = $aktivitas->first();
        $sebelumnya = $aktivitas->slice(1);

        $lanjutkan = $kartu
            ->sortBy(fn ($item) => match ($item['status']) {
                'berjalan' => 0,
                'remedial' => 1,
                'belum_mulai' => 2,
                'sementara' => 2,
                'tuntas' => 3,
                default => 4,
            })
            ->take(3)
            ->sortBy('nomor');

        // Bandingkan nilai final dengan KKM pada percobaan yang sama.
        $hasilFinal = (clone $percobaan)
            ->where('status_percobaan', 'selesai')
            ->where('status_hasil', 'final')
            ->whereNotNull('nilai_akhir')
            ->whereNotNull('batas_penguasaan_snapshot')
            ->whereIn('id_pertemuan', $kartu->pluck('pertemuan.id_pertemuan'))
            ->orderByDesc('percobaan_ke')
            ->orderByDesc('id_percobaan')
            ->get()->unique('id_pertemuan')->keyBy('id_pertemuan');

        $grafik = $kartu->map(function ($item) use ($hasilFinal) {
            $hasil = $hasilFinal->get($item['pertemuan']->getKey());
            return [
                'nomor' => $item['nomor'],
                'judul' => $item['pertemuan']->judul_pertemuan,
                'nilai' => $hasil?->nilai_akhir,
                'kkm' => $hasil?->batas_penguasaan_snapshot ?? $item['pertemuan']->batas_penguasaan,
                'jenis' => $hasil?->jenis_latihan ?? $hasil?->tipe_percobaan,
                'percobaan' => $hasil?->percobaan_ke,
            ];
        })->values();

        return view('mahasiswa.dashboard', compact(
            'ringkasan',
            'terbaru',
            'lanjutkan',
            'grafik',
            'hasilFinal',
            'sebelumnya'
        ));
    }

    public function aktif(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);

        $latihanAktif = $mahasiswa->percobaan()
            ->where('status_percobaan', 'dikerjakan')
            ->with('pertemuan')
            ->withCount('soalPercobaan')
            ->withCount([
                'soalPercobaan as terjawab_count' => function ($query) {
                    $query->where(function ($soal) {
                        $soal->where(function ($uraian) {
                            $uraian->where('tipe_soal_snapshot', 'uraian')
                                ->whereHas('jawaban', function ($jawaban) {
                                    $jawaban->whereRaw("TRIM(COALESCE(jawaban_teks, '')) <> ''");
                                });
                        })->orWhere(function ($pg) {
                            $pg->where('tipe_soal_snapshot', 'pilihan_ganda')
                                ->whereHas('jawaban', function ($jawaban) {
                                    $jawaban->whereNotNull('jawaban_dipilih_snapshot')
                                        ->where('jawaban_dipilih_snapshot', '<>', '')
                                        ->whereIn('tingkat_keyakinan', [1, 2, 3]);
                                });
                        });
                    });
                },
            ])
            ->latest('waktu_mulai')
            ->orderByDesc('id_percobaan')
            ->get();

        return view('mahasiswa.aktif', compact('latihanAktif'));
    }

    public function index(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);
        $kartu = $this->akses->kartuPertemuan($mahasiswa);

        return view('mahasiswa.latihan', compact('kartu'));
    }

    public function riwayat(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);

        $filter = $request->validate([
            'pertemuan' => [
                'nullable',
                'regex:/^(semua|[1-9][0-9]*)$/',
            ],
            'jenis' => [
                'nullable',
                Rule::in([
                    'semua',
                    'awal',
                    'remedial',
                    'penguatan',
                    'mandiri',
                ]),
            ],
        ]);

        // Ambil pertemuan yang memiliki riwayat mahasiswa.
        $daftarPertemuan = Pertemuan::whereHas(
            'percobaan',
            fn ($queryRelasi) => $queryRelasi->where('nrp_mahasiswa', $mahasiswa->nrp)
        )
            ->orderBy('nomor_pertemuan')
            ->get();

        // Secara default tampilkan pertemuan dari
        // latihan terakhir mahasiswa.
        $pertemuanId = $filter['pertemuan']
            ?? (string) (
                $mahasiswa->percobaan()
                    ->latest('waktu_mulai')
                    ->value('id_pertemuan') ?? 'semua'
            );

        if (
            $pertemuanId !== 'semua'
            && ! $daftarPertemuan->contains(
                'id_pertemuan',
                (int) $pertemuanId
            )
        ) {
            $pertemuanId = 'semua';
        }

        $jenis = $filter['jenis'] ?? 'semua';

        $pertemuanAktif = $pertemuanId === 'semua'
            ? null
            : $daftarPertemuan->firstWhere(
                'id_pertemuan',
                (int) $pertemuanId
            );

        // Load relasi sekaligus untuk menghindari N+1 query.
        $query = $mahasiswa->percobaan()->with([
            'pertemuan',
            'hasilTopik',
            'sumber.hasilTopik',
        ]);

        if ($pertemuanAktif) {
            $query->where(
                'id_pertemuan',
                $pertemuanAktif->getKey()
            );
        }

        $query->filterJenis($jenis);

        // Urutkan percobaan 1, 2, 3, ...
        // saat satu pertemuan dipilih.
        $query = $pertemuanAktif
            ? $query->orderBy('percobaan_ke')
            : $query->latest('waktu_mulai');

        $riwayat = $query
            ->paginate(10)
            ->withQueryString();

        return view('mahasiswa.riwayat', compact(
            'riwayat',
            'daftarPertemuan',
            'pertemuanId',
            'pertemuanAktif',
            'jenis'
        ));
    }

    public function detail(Request $request, Pertemuan $pertemuan)
    {
        $mahasiswa = $this->mahasiswa($request);
        abort_unless($this->akses->bolehAkses($mahasiswa, $pertemuan), 403);

        $pertemuan->load([
            'materi' => fn ($queryRelasi) => $queryRelasi->where('status_materi', 'published'),
            'materi.topik' => fn ($queryRelasi) => $queryRelasi->orderBy('urutan_topik'),
        ]);

        $dasar = $mahasiswa->percobaan()
            ->where('id_pertemuan', $pertemuan->getKey());

        $aktif = (clone $dasar)
            ->where('status_percobaan', 'dikerjakan')
            ->latest('percobaan_ke')
            ->first();

        $hasil = (clone $dasar)
            ->where('status_percobaan', 'selesai')
            ->with('hasilTopik')
            ->latest('percobaan_ke')
            ->first();

        $progres = $mahasiswa->progres()
            ->where('id_pertemuan', $pertemuan->getKey())
            ->first();

        $status = $this->akses->statusLatihan($progres, $aktif !== null, $hasil);
        $topik = $pertemuan->materi->flatMap(
            fn (Materi $materi) => $materi->topik
        );
        $nilaiTopik = $hasil?->status_hasil === 'final'
            ? $hasil->hasilTopik->keyBy('id_topik')
            : collect();
        $topikTuntas = $topik->filter(function (TopikMateri $item) use ($nilaiTopik, $hasil) {
            $nilai = $nilaiTopik->get($item->getKey())?->persentase;

            return $nilai !== null && $nilai >= $hasil->batas_penguasaan_snapshot;
        })->count();

        $berikutnya = $this->akses->pertemuanBerikutnya($pertemuan);
        $bisaLanjut = $berikutnya && $this->akses->bolehAkses($mahasiswa, $berikutnya);
        $berkasTersedia = $pertemuan->materi->filter(
            fn (Materi $materi) => $materi->path_file
                && Storage::disk('local')->exists($materi->path_file)
        )->modelKeys();

        return view('mahasiswa.pertemuan', compact(
            'pertemuan',
            'aktif',
            'hasil',
            'status',
            'topik',
            'nilaiTopik',
            'topikTuntas',
            'berikutnya',
            'bisaLanjut',
            'berkasTersedia'
        ));
    }

    private function bolehBacaMateri(Mahasiswa $mahasiswa, Materi $materi): bool
    {
        if ($materi->status_materi === 'published') {
            return $this->akses->bolehAkses($mahasiswa, $materi->pertemuan);
        }

        if ($materi->status_materi !== 'archived'
            || $materi->status_sebelum_arsip !== 'published') {
            return false;
        }

        // Akses arsip hanya untuk pemilik riwayat final pada materi ini.
        return $mahasiswa->percobaan()
            ->where('id_pertemuan', $materi->id_pertemuan)
            ->where('status_percobaan', 'selesai')
            ->where('status_hasil', 'final')
            ->whereHas('soalPercobaan.topik', function ($query) use ($materi) {
                $query->where('id_materi', $materi->getKey());
            })
            ->exists();
    }

    public function pratinjau(Request $request, Materi $materi)
    {
        $mahasiswa = $this->mahasiswa($request);
        abort_unless(
            $this->bolehBacaMateri($mahasiswa, $materi),
            403
        );

        $disk = Storage::disk('local');
        abort_unless(
            strtolower((string) $materi->tipe_file) === 'pdf'
                && $materi->path_file
                && $disk->exists($materi->path_file),
            404
        );

        $path = $disk->path($materi->path_file);
        if ($request->boolean('highlight')) {
            $query = $mahasiswa->percobaan()
                ->where('id_pertemuan', $materi->id_pertemuan)
                ->where('status_percobaan', 'selesai')
                ->where('status_hasil', 'final');
            if ($request->filled('percobaan')) {
                $query->whereKey($request->query('percobaan'));
            }
            $final = $query->latest('percobaan_ke')->first();
            $path = app(\App\Services\HighlightMateriService::class)->buat($materi, $final, $request->query('soal')) ?? $path;
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }

    public function unduh(Request $request, Materi $materi)
    {
        $mahasiswa = $this->mahasiswa($request);
        abort_unless(
            $this->bolehBacaMateri($mahasiswa, $materi),
            403
        );
        abort_unless(
            $materi->path_file
                && Storage::disk('local')->exists($materi->path_file),
            404
        );

        return Storage::disk('local')->download(
            $materi->path_file,
            $materi->nama_file_asli
        );
    }

    public function mulai(
        Request $request,
        Pertemuan $pertemuan,
        MulaiLatihanService $service
    ) {
        $mahasiswa = $this->mahasiswa($request);
        abort_unless($this->akses->bolehAkses($mahasiswa, $pertemuan), 403);

        $percobaan = $service->buatAtauLanjutkan($mahasiswa, $pertemuan);

        return redirect()->route('latihan.kerjakan', $percobaan);
    }

    public function kerjakan(Request $request, PercobaanAsesmen $percobaan)
    {
        $this->milik($request, $percobaan);

        if ($percobaan->status_percobaan === 'selesai') {
            return redirect()->route('latihan.hasil', $percobaan);
        }

        abort_unless($percobaan->status_percobaan === 'dikerjakan', 409);

        $percobaan->load([
            'pertemuan',
            'soalPercobaan' => fn ($query) => $query->orderBy('nomor_urut'),
            'soalPercobaan.jawaban',
        ]);

        return view('mahasiswa.kerjakan', compact('percobaan'));
    }

    public function durasi(Request $request, PercobaanAsesmen $percobaan)
    {
        $this->milik($request, $percobaan);
        $data = $request->validate([
            'durasi_aktif_detik' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $this->simpanDurasiAktif($percobaan, (int) $data['durasi_aktif_detik'], true);

        return response()->json(['ok' => true]);
    }

    private function simpanDurasiAktif(PercobaanAsesmen $percobaan, int $detik, bool $aktifSaja): void
    {
        // Durasi bersifat informatif, bukan dasar penilaian.
        $query = \Illuminate\Support\Facades\DB::table('percobaan_asesmen')
            ->where('id_percobaan', $percobaan->getKey())
            ->where(function ($query) use ($detik) {
                $query->whereNull('durasi_aktif_detik')
                    ->orWhere('durasi_aktif_detik', '<', $detik);
            });

        if ($aktifSaja) {
            $query->where('status_percobaan', 'dikerjakan');
        }

        $query->update(['durasi_aktif_detik' => $detik]);
    }

    public function simpan(
        SimpanLatihanRequest $request,
        PercobaanAsesmen $percobaan,
        PenilaianLatihanService $service
    ) {
        $mahasiswa = $this->milik($request, $percobaan);
        $data = $request->validated();

        $durasi = $request->validate([
            'durasi_aktif_detik' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ]);

        $service->prosesJawaban($mahasiswa, $percobaan, $data);

        if (isset($durasi['durasi_aktif_detik'])) {
            $this->simpanDurasiAktif($percobaan, (int) $durasi['durasi_aktif_detik'], false);
        }

        if ($data['aksi'] === 'selesai') {
            return redirect()->route('latihan.hasil', $percobaan)
                ->with('success', 'Jawaban latihan telah dikirim.');
        }

        return redirect()->route('latihan.aktif')->with('success', 'Jawaban sementara tersimpan.');
    }

    public function hasil(Request $request, PercobaanAsesmen $percobaan)
    {
        $this->milik($request, $percobaan);
        abort_unless($percobaan->status_percobaan === 'selesai', 404);

        if ($percobaan->status_hasil !== 'final') {
            return view('mahasiswa.hasil-menunggu', compact('percobaan'));
        }

        $percobaan->load([
            'pertemuan',
            'hasilTopik.topik',
            'rekomendasi.chunk.topik',
            'soalPercobaan' => fn ($query) => $query->orderBy('nomor_urut'),
            'soalPercobaan.jawaban',
        ]);

        // Cocokkan laporan berdasarkan soal dan versi, termasuk percobaan sebelumnya.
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

        $hasilTerbaru = $percobaan->mahasiswa->percobaan()
            ->where('id_pertemuan', $percobaan->id_pertemuan)
            ->where('status_percobaan', 'selesai')
            ->latest('percobaan_ke')
            ->value('id_percobaan');

        $bolehMulaiUlang = (int) $hasilTerbaru === $percobaan->getKey();

        return view('mahasiswa.hasil', compact(
            'percobaan',
            'laporan',
            'bolehMulaiUlang'
        ));
    }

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

            // Kunci yang sama dengan pemilihan paket baru; snapshot lama tidak diubah.
            \App\Models\Soal::whereKey($soalPercobaan->id_soal)->lockForUpdate()->firstOrFail();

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

        if ($laporan->wasRecentlyCreated) {
            try {
                PeriksaLaporanSoal::antrekan($laporan->getKey());
            } catch (\Throwable $e) {
                // Laporan tetap tersimpan, admin dapat mengirim ulang.
                $laporan->refresh();
            }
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


    private function mahasiswa(Request $request): Mahasiswa
    {
        return $request->user()
            ->mahasiswa()
            ->firstOrFail();
    }

    private function milik(Request $request, PercobaanAsesmen $percobaan): Mahasiswa
    {
        $mahasiswa = $this->mahasiswa($request);
        abort_unless($mahasiswa->nrp === $percobaan->nrp_mahasiswa, 404);

        return $mahasiswa;
    }

}
