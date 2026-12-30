<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Pertemuan;
use App\Models\Soal;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class MateriController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])],
        ]);

        $q = trim($filter['q'] ?? '');
        $status = $filter['status'] ?? '';

        $statistik = Materi::selectRaw('status_materi, COUNT(*) as jumlah')
            ->groupBy('status_materi')
            ->pluck('jumlah', 'status_materi');

        $daftar = Materi::with(['pertemuan', 'generasiBank'])
            ->withCount('topik')
            ->withExists(['pertemuan as memiliki_riwayat' => function ($query) {
                $query->whereHas('percobaan')
                    ->orWhereExists(function ($progres) {
                        $progres->selectRaw('1')
                            ->from('progres_pertemuan')
                            ->whereColumn('progres_pertemuan.id_pertemuan', 'pertemuan.id_pertemuan');
                    });
            }])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('judul_materi', 'like', "%$q%")
                        ->orWhere('nama_file_asli', 'like', "%$q%")
                        ->orWhereHas('pertemuan', function ($pertemuan) use ($q) {
                            $pertemuan->where('judul_pertemuan', 'like', "%$q%")
                                ->when(
                                    ctype_digit($q),
                                    fn ($p) => $p->orWhere('nomor_pertemuan', (int) $q)
                                );
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status_materi', $status))
            ->orderBy(
                Pertemuan::select('nomor_pertemuan')
                    ->whereColumn(
                        'pertemuan.id_pertemuan',
                        'materi.id_pertemuan'
                    )
            )
            ->orderBy('id_pertemuan')
            ->orderBy('id_materi')
            ->paginate(12)
            ->withQueryString();

        $kunciGlobal = \App\Models\PengaturanPembelajaran::kunciAktif();

        return view('materi.index', compact('daftar', 'statistik', 'q', 'status', 'kunciGlobal'));
    }

    public function destroy(Materi $materi)
    {
        try {
            $path = DB::transaction(function () use ($materi) {
                $pertemuan = Pertemuan::whereKey($materi->id_pertemuan)
                    ->lockForUpdate()
                    ->firstOrFail();

                $materi = Materi::whereKey($materi->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $generasi = $materi->generasiBank()->lockForUpdate()->first();

                if ($materi->status_pemrosesan === 'diproses'
                    || $generasi?->status === 'diproses'
                    || DB::table('job_bank_nlp')
                        ->where('id_materi', $materi->getKey())
                        ->where(function ($query) {
                            $query->whereIn('status', ['baru', 'queued', 'processing', 'paused'])
                                ->orWhere(function ($query) {
                                    $query->where('status', 'completed')
                                        ->whereNotNull('lanjut_otomatis_pada');
                                });
                        })->exists()) {
                    throw ValidationException::withMessages([
                        'hapus_materi' => 'Materi sedang diproses. Selesaikan pemrosesan sebelum menghapusnya.',
                    ]);
                }

                $adaProgres = DB::table('progres_pertemuan')
                    ->where('id_pertemuan', $pertemuan->getKey())
                    ->exists();

                if ($pertemuan->percobaan()->exists() || $adaProgres) {
                    throw ValidationException::withMessages([
                        'hapus_materi' => 'Pertemuan ini sudah memiliki riwayat latihan atau progres mahasiswa. Arsipkan materi untuk mempertahankan riwayat.',
                    ]);
                }

                $topik = DB::table('topik_materi')->where('id_materi', $materi->getKey());
                $topikIds = $topik->lockForUpdate()->pluck('id_topik');

                $chunk = DB::table('chunk_materi')->whereIn('id_topik', $topikIds);
                $chunkIds = $chunk->lockForUpdate()->pluck('id_chunk');

                $soal = DB::table('soal')->whereIn('id_topik', $topikIds);
                $soalIds = $soal->lockForUpdate()->pluck('id_soal');

                $opsi = DB::table('opsi_soal')->whereIn('id_soal', $soalIds);
                $opsiIds = $opsi->lockForUpdate()->pluck('id_opsi');

                $terhubungRiwayat = DB::table('soal_percobaan')
                    ->whereIn('id_soal', $soalIds)
                    ->orWhereIn('id_topik', $topikIds)
                    ->exists()
                    || DB::table('jawaban_mahasiswa')->whereIn('id_opsi_dipilih', $opsiIds)->exists()
                    || DB::table('hasil_topik_percobaan')->whereIn('id_topik', $topikIds)->exists()
                    || DB::table('rekomendasi_belajar')->whereIn('id_chunk', $chunkIds)->exists()
                    || DB::table('riwayat_perubahan_soal')->whereIn('id_soal', $soalIds)->exists();

                if ($terhubungRiwayat) {
                    throw ValidationException::withMessages([
                        'hapus_materi' => 'Materi atau bank soalnya masih terhubung dengan riwayat mahasiswa atau koreksi soal.',
                    ]);
                }

                $path = $materi->path_file;
                $diterbitkan = $materi->status_materi === 'published';

                $opsi->delete();
                $soal->delete();
                $chunk->delete();
                $topik->delete();
                $materi->generasiBank()->delete();
                DB::table('job_bank_nlp')->where('id_materi', $materi->getKey())->delete();
                DB::table('permintaan_stok_nlp')
                    ->where('id_materi', $materi->getKey())
                    ->delete();

                DB::table('notifikasi')
                    ->where(function ($query) use ($materi) {
                        $query->where('kunci_peristiwa', 'like', 'materi:' . $materi->getKey() . ':%')
                            ->orWhere('kunci_peristiwa', 'like', 'bank:' . $materi->getKey() . ':%');
                    })
                    ->delete();

                $materi->delete();

                // Hapus induk jika materi terakhir sudah dihapus.
                if (! $pertemuan->materi()->exists()) {
                    $pertemuan->delete();

                    return $path;
                }

                // Pertahankan pertemuan yang masih memiliki materi lain.
                $sisa = $pertemuan->materi()
                    ->where('status_materi', 'published')
                    ->with('topik')
                    ->get();

                if ($sisa->isEmpty()) {
                    $pertemuan->update([
                        'status_pertemuan' => $pertemuan->status_pertemuan === 'archived'
                            ? 'archived'
                            : 'draft',
                        'jumlah_soal_awal' => 20,
                    ]);
                } elseif ($diterbitkan) {
                    $topikSisa = $sisa->flatMap->topik;
                    $total = $topikSisa->sum('kuota_soal_awal');
                    $stok = Soal::tersedia()
                        ->whereIn('id_topik', $topikSisa->pluck('id_topik'))
                        ->count();

                    if ($total < 1 || $stok < $topikSisa->count()) {
                        throw ValidationException::withMessages([
                            'hapus_materi' => 'Bank soal materi yang tersisa belum memenuhi kuota latihan.',
                        ]);
                    }

                    $pertemuan->update([
                        'jumlah_soal_awal' => $total,
                    ]);
                }

                return $path;
            }, 3);
        } catch (ValidationException $e) {
            return back()->with('hapus_materi_error', $e->errors()['hapus_materi'][0]);
        } catch (QueryException $e) {
            if ((string) ($e->errorInfo[0] ?? '') !== '23000') {
                throw $e;
            }

            return back()->with(
                'hapus_materi_error',
                'Materi masih terhubung dengan data lain sehingga tidak dapat dihapus.'
            );
        }

        // Hapus dokumen sumber setelah transaksi database berhasil.
        if ($path && ! Materi::where('path_file', $path)->exists()) {
            try {
                $disk = Storage::disk('local');
                if ($disk->exists($path) && ! $disk->delete($path)) {
                    return redirect()
                        ->route('materi.index')
                        ->with('hapus_materi_error', 'Data materi dihapus, tetapi berkas sumber belum dapat dibersihkan.');
                }
            } catch (Throwable $e) {
                report($e);

                return redirect()
                    ->route('materi.index')
                    ->with('hapus_materi_error', 'Data materi dihapus, tetapi berkas sumber belum dapat dibersihkan.');
            }
        }

        return redirect()
            ->route('materi.index')
            ->with('success', 'Materi dan data terkait berhasil dihapus. Pertemuan kosong ikut dihapus.');
    }

    public function create()
    {
        $pertemuan = Pertemuan::where('status_pertemuan', '!=', 'archived')
            ->orderBy('nomor_pertemuan')
            ->get()
            ->keyBy('nomor_pertemuan');

        return view('materi.create', compact('pertemuan'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nomor_pertemuan' => ['required', 'integer', 'between:1,16'],
            'judul_pertemuan' => ['nullable', 'string', 'max:200'],
            'judul_materi' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'file' => ['required', 'file', 'mimes:pdf,pptx', 'extensions:pdf,pptx', 'max:20480'],
        ]);

        $file = $request->file('file');
        $path = $file->store('materi', 'local');

        if ($path === false) {
            return back()->withErrors(['file' => 'Dokumen tidak dapat disimpan.']);
        }

        try {
            $materi = DB::transaction(function () use ($data, $file, $path) {
                $pertemuan = Pertemuan::where('status_pertemuan', '!=', 'archived')->firstOrCreate(
                    ['nomor_pertemuan' => $data['nomor_pertemuan']],
                    ['judul_pertemuan' => $data['judul_pertemuan'] ?? 'Pertemuan ' . $data['nomor_pertemuan']]
                );

                $pertemuan = Pertemuan::lockForUpdate()->findOrFail($pertemuan->getKey());

                if ($pertemuan->status_pertemuan !== 'draft' || $pertemuan->materi()->exists() || $pertemuan->percobaan()->exists()) {
                    throw ValidationException::withMessages([
                        'nomor_pertemuan' => 'Nomor pertemuan sudah digunakan.',
                    ]);
                }

                return $pertemuan->materi()->create([
                    'judul_materi' => $data['judul_materi'],
                    'deskripsi' => $data['deskripsi'] ?? null,
                    'nama_file_asli' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'path_file' => $path,
                    'tipe_file' => strtolower($file->getClientOriginalExtension()),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()
            ->route('materi.show', $materi)
            ->with('success', 'Materi diunggah. Jalankan pemrosesan untuk membaca dokumen.');
    }

    public function show(Request $request, Materi $materi)
    {
        $materi->load('pertemuan');
        $materi->setRelation('generasiBank', null);

        if ($materi->status_pemrosesan === 'berhasil') {
            $materi->load([
                'generasiBank',
                'topik' => fn ($q) => $q->orderBy('urutan_topik')->withCount([
                    'soal as soal_valid' => fn ($q) => $q->tersedia(),
                ]),
            ]);
        }

        // Ingat tahap terakhir hanya untuk alur draft NLP yang sudah diekstrak.
        $kunciTahap = 'materi.tahap.' . $request->user()->getAuthIdentifier() . '.' . $materi->getKey();
        $workflowNlp = $materi->status_pemrosesan === 'berhasil'
            && $materi->nlp_registry_version
            && $materi->status_materi === 'draft';

        if ($workflowNlp) {
            $tahap = $request->query('tahap');

            if (in_array($tahap, ['2', '3'], true)) {
                $request->session()->put($kunciTahap, $tahap);
            } elseif ($tahap === null) {
                $tahapTerakhir = $request->session()->get($kunciTahap);

                if (in_array($tahapTerakhir, ['2', '3'], true)) {
                    return redirect()->route('materi.show', [
                        'materi' => $materi,
                        'tahap' => $tahapTerakhir,
                    ]);
                }
            }
        } else {
            $request->session()->forget($kunciTahap);
        }

        $daftarPertemuan = Pertemuan::where('status_pertemuan', '!=', 'archived')
            ->orderBy('nomor_pertemuan')
            ->get()
            ->keyBy('nomor_pertemuan');

        return view('materi.show', compact('materi', 'daftarPertemuan'));
    }

    // Nama route lama dipertahankan, tetapi kontrak sinkron lama tidak digunakan.
    public function proses(Materi $materi)
    {
        abort(409, 'Gunakan alur ekstraksi NLP terbaru pada halaman tambah materi.');
    }

    public function generasi(Request $request, Materi $materi)
    {
        abort(409, 'Gunakan generasi bank NLP berdasarkan blueprint Bloom pada detail materi.');
    }

    public function simpanBank(Request $request, Materi $materi)
    {
        abort(409, 'Gunakan penerbitan bank NLP berdasarkan blueprint Bloom pada detail materi.');
    }
}
