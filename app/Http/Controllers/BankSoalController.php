<?php

namespace App\Http\Controllers;

use App\Models\Pertemuan;
use App\Models\Soal;
use App\Models\TopikMateri;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BankSoalController extends Controller
{
    public function index()
    {
        $daftar = Pertemuan::with([
            'materi.topik' => fn ($topik) => $topik->withCount([
                'soal',
                'soal as siap_count' => fn ($soal) => $soal->tersedia(),
            ]),
        ])
            ->orderBy('nomor_pertemuan')
            ->get();

        return view('admin.bank.index', compact('daftar'));
    }

    public function pertemuan(Pertemuan $pertemuan)
    {
        $pertemuan->load([
            'materi.topik' => fn ($q) => $q->withCount([
                'soal',
                'soal as siap_count' => fn ($q) => $q->tersedia(),
            ]),
        ]);

        return view('admin.bank.pertemuan', compact('pertemuan'));
    }

    public function hapusPertemuan(Pertemuan $pertemuan)
    {
        $id = $pertemuan->getKey();
        $kembali = redirect()->route('bank.index');

        try {
            $alasan = DB::transaction(function () use ($id): ?string {
                $pertemuan = Pertemuan::whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $materi = DB::table('materi')->where('id_pertemuan', $id);
                $materiIds = $materi->lockForUpdate()->pluck('id_materi');

                $generasi = DB::table('generasi_bank_materi')
                    ->whereIn('id_materi', $materiIds);

                $sedangDiproses = $generasi->lockForUpdate()
                    ->get(['status'])
                    ->contains('status', 'diproses');

                if ($sedangDiproses) {
                    return 'Bank soal sedang dibentuk. Tunggu proses selesai sebelum menghapus pertemuan.';
                }

                $topik = DB::table('topik_materi')->whereIn('id_materi', $materiIds);
                $topikIds = $topik->lockForUpdate()->pluck('id_topik');

                $chunk = DB::table('chunk_materi')->whereIn('id_topik', $topikIds);
                $chunkIds = $chunk->lockForUpdate()->pluck('id_chunk');

                $soal = DB::table('soal')->whereIn('id_topik', $topikIds);
                $soalIds = $soal->lockForUpdate()->pluck('id_soal');

                $opsi = DB::table('opsi_soal')->whereIn('id_soal', $soalIds);
                $opsiIds = $opsi->lockForUpdate()->pluck('id_opsi');

                $terhubungMahasiswa = $pertemuan->percobaan()->exists()
                    || DB::table('progres_pertemuan')->where('id_pertemuan', $id)->exists()
                    || DB::table('soal_percobaan')
                        ->whereIn('id_soal', $soalIds)
                        ->orWhereIn('id_topik', $topikIds)
                        ->exists()
                    || DB::table('jawaban_mahasiswa')->whereIn('id_opsi_dipilih', $opsiIds)->exists()
                    || DB::table('hasil_topik_percobaan')->whereIn('id_topik', $topikIds)->exists()
                    || DB::table('rekomendasi_belajar')->whereIn('id_chunk', $chunkIds)->exists();

                if ($terhubungMahasiswa) {
                    return 'Pertemuan atau bank soal ini terhubung dengan latihan, jawaban, atau progres mahasiswa.';
                }

                $adaRiwayatKoreksi = DB::table('riwayat_perubahan_soal')
                    ->whereIn('id_soal', $soalIds)
                    ->exists();

                if ($adaRiwayatKoreksi) {
                    return 'Bank soal ini memiliki riwayat koreksi sehingga tidak dapat dihapus.';
                }

                // Hapus hanya data milik pertemuan ini. FK tetap menjaga referensi dari luar.
                $opsi->delete();
                $soal->delete();
                $chunk->delete();
                $topik->delete();
                $generasi->delete();
                $materi->delete();
                $pertemuan->delete();

                return null;
            }, 3);
        } catch (QueryException $e) {
            $kode = (int) ($e->errorInfo[1] ?? 0);
            $pesan = (string) ($e->errorInfo[2] ?? '');
            $isFkError = $kode === 1451
                || (in_array($kode, [19, 787], true) && str_contains($pesan, 'FOREIGN KEY'));

            if (! $isFkError) {
                throw $e;
            }

            $alasan = 'Masih ada data lain yang merujuk ke pertemuan, materi, atau soal ini.';
        }

        if ($alasan !== null) {
            return $kembali->with('hapus_pertemuan_error', $alasan);
        }

        return $kembali->with('success', 'Pertemuan dan bank soalnya berhasil dihapus.');
    }

    public function topik(Request $request, TopikMateri $topik)
    {
        $topik->load('materi.pertemuan');

        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::in(['draft', 'menunggu_validasi', 'valid', 'ditolak', 'nonaktif', 'karantina'])],
            'level' => ['nullable', Rule::in(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'])],
        ]);

        $daftar = $topik->soal()
            ->when($filter['q'] ?? null, function ($q, $teks) {
                $q->where(fn ($x) => $x->where('pertanyaan', 'like', "%$teks%")
                    ->orWhere('konsep_target', 'like', "%$teks%"));
            })
            ->when($filter['status'] ?? null, fn ($q, $status) => match ($status) {
                'nonaktif' => $q->where('is_aktif', false),
                'karantina' => $q->karantina(),
                'valid' => $q->tersedia(),
                default => $q->where('status_validasi', $status),
            })
            ->when($filter['level'] ?? null, fn ($q, $level) => $q->where('level_kognitif', $level))
            ->withCount('pemakaian')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.bank.topik', compact('topik', 'daftar', 'filter'));
    }

    public function show(Soal $soal)
    {
        $soal->load([
            'topik.materi.pertemuan',
            'opsi' => fn ($q) => $q->orderBy('label_opsi'),
            'chunk',
        ])->loadCount(['pemakaian', 'riwayatPerubahan']);

        return view('admin.bank.show', compact('soal'));
    }

    public function edit(Soal $soal)
    {
        $soal->load([
            'opsi' => fn ($q) => $q->orderBy('label_opsi'),
            'topik',
        ]);

        return view('admin.bank.edit', compact('soal'));
    }

    public function update(Request $request, Soal $soal)
    {
        abort_unless($soal->tipe_soal === 'pilihan_ganda', 409, 'Editor uraian belum tersedia.');
        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'max:10000'],
            'penjelasan_jawaban' => ['nullable', 'string', 'max:10000'],
            'level_kognitif' => ['nullable', Rule::in(['C1', 'C2', 'C3', 'C4'])],
            'opsi' => ['required', 'array', 'min:2', 'max:5'],
            'opsi.*' => ['nullable', 'string', 'max:10000'],
            'kunci' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($data, $soal) {
            $soal = Soal::whereKey($soal->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $laporanAktif = $soal->laporanAktif()->with(['pemeriksaan' => fn ($query) => $query->orderByDesc('pemeriksaan_ke')])->get();
            $revisi = $laporanAktif->filter(fn ($laporan) => $laporan->pemeriksaan->first()?->keputusan_akhir === 'revise');
            abort_if($laporanAktif->isNotEmpty() && $revisi->isEmpty(), 409,
                'Selesaikan keputusan laporan sebelum mengedit soal yang dikarantina.');
            abort_if($laporanAktif->count() !== $revisi->count(), 409,
                'Masih ada laporan lain yang belum disetujui untuk revisi.');
            $sebelum = $soal->load('opsi')->toArray();
            $opsi = $soal->opsi()->get()->keyBy('id_opsi');

            $opsiValid = $opsi->has($data['kunci'])
                && $opsi->count() === count($data['opsi'])
                && $opsi->keys()->diff(array_keys($data['opsi']))->isEmpty();

            if (! $opsiValid) {
                throw ValidationException::withMessages([
                    'opsi' => 'Opsi dan kunci harus berasal dari soal ini.',
                ]);
            }

            foreach ($opsi as $id => $item) {
                if (! filled($data['opsi'][$id])) {
                    throw ValidationException::withMessages([
                        'opsi' => 'Setiap opsi perlu teks.',
                    ]);
                }
            }

            $fingerprint = Soal::fingerprint($data['pertanyaan']);
            if (Soal::fingerprintAda($data['pertanyaan'], $soal->getKey())) {
                throw ValidationException::withMessages([
                    'pertanyaan' => 'Pertanyaan ini sudah ada di bank soal.',
                ]);
            }

            $payload = collect($data)->except(['opsi', 'kunci'])->all() + [
                'versi' => $soal->versi + 1,
                'fingerprint_soal' => $fingerprint,
            ];
            $metadata = $soal->metadata_nlp_json;

            $itemNlp = $metadata['private_item'] ?? $metadata;

            if (is_array($itemNlp) && isset($itemNlp['question'])) {
                $itemNlp['question']['stem'] = $data['pertanyaan'];
                $itemNlp['question']['explanation'] = $data['penjelasan_jawaban'] ?? '';
                $itemNlp['question']['options'] = $opsi->sortBy('label_opsi')
                    ->map(fn ($item) => $data['opsi'][$item->getKey()])
                    ->values()->all();
                $itemNlp['question']['key'] = $opsi->get($data['kunci'])->label_opsi;
                $itemNlp['bloom'] = $data['level_kognitif'] ?? $soal->level_kognitif;

                $tampilan = [
                    'display_options' => $itemNlp['question']['options'],
                    'display_key' => $itemNlp['question']['key'],
                ];

                foreach ($tampilan as $field => $nilai) {
                    if (array_key_exists($field, $itemNlp)) {
                        $itemNlp[$field] = $nilai;
                    }
                    if (array_key_exists($field, $itemNlp['question'])) {
                        $itemNlp['question'][$field] = $nilai;
                    }
                    if (isset($metadata['private_item']) && array_key_exists($field, $metadata)) {
                        $metadata[$field] = $nilai;
                    }
                }

                // Hasil review versi sebelumnya tidak berlaku untuk edit manual.
                unset($itemNlp['review'], $itemNlp['review_revisi']);

                if (isset($metadata['private_item'])) {
                    unset($metadata['review']);
                    $metadata['private_item'] = $itemNlp;
                } else {
                    $metadata = $itemNlp;
                }

                $payload['metadata_nlp_json'] = $metadata;
            }

            if ($revisi->isNotEmpty()) {
                $berubah = $soal->pertanyaan !== $data['pertanyaan']
                    || (string) $soal->penjelasan_jawaban !== (string) ($data['penjelasan_jawaban'] ?? '')
                    || $opsi->contains(fn ($item) => $item->isi_opsi !== $data['opsi'][$item->getKey()]
                        || (bool) $item->is_benar !== ((int) $item->getKey() === (int) $data['kunci']));
                abort_unless($berubah, 422, 'Ubah isi atau kunci soal sebelum menyelesaikan revisi.');
            }

            $soal->update($payload);

            foreach ($opsi as $id => $item) {
                $item->update([
                    'isi_opsi' => $data['opsi'][$id],
                    'is_benar' => (int) $id === (int) $data['kunci'],
                ]);
            }

            foreach ($revisi as $laporan) {
                $pemeriksaan = $laporan->pemeriksaan->first();
                $soal->riwayatPerubahan()->create([
                    'id_pemeriksaan' => $pemeriksaan->getKey(),
                    'versi_sebelum' => $sebelum['versi'],
                    'versi_sesudah' => $soal->versi,
                    'data_sebelum' => $sebelum,
                    'data_sesudah' => $soal->fresh('opsi')->toArray(),
                    'alasan' => $pemeriksaan->alasan_keputusan,
                ]);
                $pemeriksaan->update(['diterapkan_pada' => now()]);
                $laporan->update(['status_laporan' => 'selesai', 'waktu_selesai' => now()]);
                $laporan->pelapor->user->notifikasi()->create([
                    'id_laporan' => $laporan->getKey(),
                    'pesan' => 'Perbaikan soal untuk laporan #' . $laporan->getKey() . ' telah selesai.',
                ]);
            }
        }, 3);

        return redirect()
            ->route('bank.show', $soal)
            ->with('success', 'Soal diperbarui. Riwayat latihan tetap memakai snapshot aslinya.');
    }

    public function status(Soal $soal)
    {
        abort_unless($soal->status_validasi === 'valid', 404);

        DB::transaction(function () use ($soal) {
            $terkunci = Soal::whereKey($soal->getKey())->lockForUpdate()->firstOrFail();

            abort_if($terkunci->laporanAktif()->exists(), 409, 'Selesaikan laporan sebelum mengubah status soal.');

            $terkunci->update([
                'is_aktif' => ! $terkunci->is_aktif,
                'versi' => $terkunci->versi + 1,
            ]);
        });

        return back()->with('success', 'Status soal diperbarui.');
    }

    public function destroy(Soal $soal)
    {
        try {
            DB::transaction(function () use ($soal) {
                $soal = Soal::whereKey($soal->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($soal->pemakaian()->exists() || $soal->riwayatPerubahan()->exists()) {
                    throw ValidationException::withMessages([
                        'soal' => 'Soal sudah dipakai atau memiliki riwayat koreksi. Nonaktifkan agar tidak digunakan lagi.',
                    ]);
                }

                $soal->delete();
            });
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) !== 1451) {
                throw $e;
            }

            return back()->withErrors([
                'soal' => 'Soal terhubung dengan riwayat dan tidak dapat dihapus.',
            ]);
        }

        return redirect()
            ->route('bank.topik', $soal->id_topik)
            ->with('success', 'Soal dihapus.');
    }
}