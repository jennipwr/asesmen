<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Pertemuan;
use App\Models\Soal;
use App\Services\NlpClient;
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

                if ($materi->status_pemrosesan === 'diproses' || $generasi?->status === 'diproses' || DB::table('job_bank_nlp')->where('id_materi', $materi->getKey())->whereIn('status', ['baru','queued','processing','paused'])->exists()) {
                    throw ValidationException::withMessages([
                        'hapus_materi' => 'Materi sedang diproses. Selesaikan pemrosesan sebelum menghapusnya.',
                    ]);
                }

                $adaProgres = DB::table('progres_pertemuan')
                    ->where('id_pertemuan', $pertemuan->getKey())
                    ->exists();

                if ($pertemuan->percobaan()->exists() || $adaProgres) {
                    throw ValidationException::withMessages([
                        'hapus_materi' => 'Pertemuan ini sudah memiliki riwayat latihan atau progres mahasiswa. Materi tidak dapat dihapus.',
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
                $materi->delete();

                // Pertemuan tetap ada. Sesuaikan kuota jika materi terbit dihapus.
                $sisa = $pertemuan->materi()
                    ->where('status_materi', 'published')
                    ->with('topik')
                    ->get();

                if ($sisa->isEmpty()) {
                    $pertemuan->update([
                        'status_pertemuan' => 'draft',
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
            ->with('success', 'Materi dan bank soal terkait berhasil dihapus.');
    }

    public function create()
    {
        $pertemuan = Pertemuan::orderBy('nomor_pertemuan')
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
                $pertemuan = Pertemuan::firstOrCreate(
                    ['nomor_pertemuan' => $data['nomor_pertemuan']],
                    ['judul_pertemuan' => $data['judul_pertemuan'] ?? 'Pertemuan ' . $data['nomor_pertemuan']]
                );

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

    public function show(Materi $materi)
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

        return view('materi.show', compact('materi'));
    }

    public function proses(Materi $materi, NlpClient $nlp)
    {
        abort_if($materi->nlp_request_id, 409, 'Gunakan alur NLP pada detail materi.');
        $locked = Materi::whereKey($materi->getKey())
            ->whereIn('status_pemrosesan', ['belum_diproses', 'gagal'])
            ->update([
                'status_pemrosesan' => 'diproses',
                'pesan_error' => null,
            ]);

        abort_unless($locked === 1, 409);

        try {
            $nlp->ekstrak($materi);
        } catch (Throwable $e) {
            if ($materi->fresh()->status_pemrosesan !== 'berhasil') {
                $materi->update([
                    'status_pemrosesan' => 'gagal',
                    'pesan_error' => NlpClient::pesan($e),
                ]);
            }

            return back()->withErrors(['file' => NlpClient::pesan($e)]);
        }

        return back()->with('success', 'Materi berhasil diekstrak. Pengaturan soal sekarang tersedia.');
    }

    public function generasi(Request $request, Materi $materi, NlpClient $nlp)
    {
        abort_if($materi->nlp_request_id, 409, 'Gunakan alur NLP pada detail materi.');
        $data = $this->pengaturan($request, $materi);
        $kurang = [];

        foreach ($materi->topik as $t) {
            $stok = $t->soal()
                ->where('is_aktif', true)
                ->whereNotExists(Soal::laporanAktifQuery())
                ->whereIn('status_validasi', ['valid', 'draft'])
                ->count();

            $target = max($data['kuota'][$t->id_topik], $data['minimum_stok'] ?? 0);
            $jumlah = $target - $stok;

            if ($jumlah > 0) {
                $kurang[$t->id_topik] = $jumlah;
            }
        }

        if (! $kurang) {
            return back()
                ->withInput()
                ->with('success', 'Stok memenuhi kuota. Klik Simpan Bank Soal untuk menerbitkannya.');
        }

        if (array_sum($kurang) > 200) {
            return back()
                ->withInput()
                ->withErrors(['generasi' => 'Generasi maksimal 200 soal per permintaan. Kurangi target stok untuk tahap ini.']);
        }

        try {
            $jumlah = $nlp->generasi($materi, $kurang);
        } catch (Throwable $e) {
            return back()->withInput()->withErrors(['generasi' => NlpClient::pesan($e)]);
        }

        return back()
            ->withInput()
            ->with('success', "$jumlah soal unik disimpan sebagai draf. Periksa stok sebelum menyimpan bank soal.");
    }

    public function simpanBank(Request $request, Materi $materi)
    {
        abort_if($materi->nlp_request_id, 409, 'Gunakan alur NLP pada detail materi.');
        $data = $this->pengaturan($request, $materi);

        DB::transaction(function () use ($materi, $data) {
            $pertemuan = Pertemuan::whereKey($materi->id_pertemuan)
                ->lockForUpdate()
                ->firstOrFail();

            $materi = Materi::whereKey($materi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            foreach ($materi->topik as $t) {
                $kuota = (int) $data['kuota'][$t->id_topik];
                $soal = $t->soal()
                    ->where('is_aktif', true)
                    ->whereNotExists(Soal::laporanAktifQuery())
                    ->whereIn('status_validasi', ['valid', 'draft'])
                    ->lockForUpdate()
                    ->get();

                if ($soal->count() < $kuota) {
                    throw ValidationException::withMessages([
                        'kuota' => 'Stok soal topik ' . $t->nama_topik . ' belum memenuhi kuota.',
                    ]);
                }

                if ($t->blueprint_bloom_json !== null) {
                    $bloom = app(\App\Services\DistribusiBloom::class);
                    if (!$bloom->validasi($t->blueprint_bloom_json, $kuota)) {
                        throw ValidationException::withMessages(['kuota' => 'Kuota tidak sesuai blueprint '.$t->nama_topik]);
                    }
                    foreach ($t->blueprint_bloom_json as $level => $n) {
                        $tipe = in_array($level, ['C5', 'C6'], true) ? 'uraian' : 'pilihan_ganda';
                        if ($soal->where('level_kognitif', $level)->where('tipe_soal', $tipe)->count() < $n) {
                            throw ValidationException::withMessages(['kuota' => "Stok {$level} topik {$t->nama_topik} belum cukup."]);
                        }
                    }
                }
                $draftIds = $soal->where('status_validasi', 'draft')->modelKeys();
                $t->soal()->whereKey($draftIds)->update(['status_validasi' => 'valid']);
                $t->update(['kuota_soal_awal' => $kuota]);
            }

            $materi->update(['status_materi' => 'published']);

            $materiTerbit = $pertemuan->materi()
                ->where('status_materi', 'published')
                ->with('topik')
                ->get();

            $total = $materiTerbit->flatMap->topik->sum('kuota_soal_awal');


            $stok = Soal::tersedia()
                ->whereHas('topik.materi', function ($q) use ($pertemuan) {
                    $q->where('id_pertemuan', $pertemuan->getKey())
                        ->where('status_materi', 'published');
                })
                ->count();

            if ($stok < $total) {
                throw ValidationException::withMessages([
                    'kuota' => 'Stok bank soal pertemuan belum cukup untuk kuota latihan.',
                ]);
            }

            $pertemuan->update([
                'jumlah_soal_awal' => $total,
                'batas_penguasaan' => $data['batas_penguasaan'],
                'status_pertemuan' => 'published',
            ]);
        });

        return redirect()
            ->route('bank.pertemuan', $materi->id_pertemuan)
            ->with('success', 'Bank soal dan pengaturan latihan disimpan.');
    }

    private function pengaturan(Request $request, Materi $materi): array
    {
        abort_unless($materi->status_pemrosesan === 'berhasil', 409, 'Selesaikan ekstraksi materi terlebih dahulu.');

        $materi->load('topik');

        $data = $request->validate([
            'batas_penguasaan' => ['required', 'numeric', 'between:0,100'],
            'minimum_stok' => ['nullable', 'integer', 'between:1,50'],
            'kuota' => ['required', 'array'],
            'kuota.*' => ['required', 'integer', 'between:1,50'],
        ]);

        $ids = $materi->topik->modelKeys();
        $jumlahKuotaValid = count($ids) === count($data['kuota'])
            && empty(array_diff($ids, array_keys($data['kuota'])));

        if (! $ids || ! $jumlahKuotaValid || array_sum($data['kuota']) > 200) {
            throw ValidationException::withMessages([
                'kuota' => 'Isi kuota setiap topik. Jumlah maksimal 200 soal per materi.',
            ]);
        }

        return $data;
    }
}