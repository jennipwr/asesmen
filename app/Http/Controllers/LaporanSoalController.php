<?php

namespace App\Http\Controllers;

use App\Models\LaporanSoal;
use App\Services\PutuskanLaporanSoal;
use App\Services\RevisiSoalNlp;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

class LaporanSoalController extends Controller
{
    public function index(Request $request)
    {
        if (app()->environment('local') && $request->boolean('preview')) {
            return $this->preview($request);
        }
        $q = trim($request->string('q')->toString());
        $ringkasan = LaporanSoal::selectRaw('status_laporan, COUNT(*) as jumlah')->groupBy('status_laporan')->pluck('jumlah', 'status_laporan');
        $status = $request->query('status', '');
        $daftar = LaporanSoal::with(['pelapor.user', 'soalPercobaan', 'pemeriksaan' => fn ($query) => $query->orderByDesc('pemeriksaan_ke')])->when($q !== '', fn ($query) => $query->where(fn ($query) => $query->where('nrp_pelapor', 'like', "%$q%")
            ->orWhereHas('pelapor.user', fn ($user) => $user->where('nama', 'like', "%$q%"))
            ->orWhere('kategori', 'like', "%$q%")
            ->orWhereHas('soalPercobaan', fn ($soal) => $soal->where('pertanyaan_snapshot', 'like', "%$q%")))
        )->when(in_array($status, ['menunggu_admin','gagal','menunggu','diproses','selesai'], true), fn ($query) => $query->where('status_laporan', $status))->latest()->paginate(15)->withQueryString();

        return view('admin.laporan.index', compact('daftar', 'ringkasan', 'q', 'status'));
    }

    private function preview(Request $request)
    {
        $cases = [
            ['C3', 'revise', 'Manakah penerapan SIM yang mendukung pengambilan keputusan manajerial?', 'Dua opsi dapat dianggap benar.', 'jawaban_tidak_sesuai'],
            ['C5', 'disable', 'Evaluasilah efektivitas SIM berdasarkan kualitas informasi yang dihasilkan.', 'Rubrik tidak sesuai dengan pertanyaan.', 'rubrik_tidak_sesuai'],
            ['C2', 'keep', 'Apa fungsi utama sistem informasi manajemen?', 'Saya kurang memahami pilihan jawaban.', 'soal_tidak_jelas'],
            ['C6', 'needs_review', 'Rancanglah alur penyajian informasi untuk mendukung evaluasi kinerja.', 'Konteks rancangan kurang jelas.', 'soal_tidak_jelas'],
        ];
        $items = collect($cases)->map(function ($case, $i) {
            [$bloom, $recommendation, $question, $reason, $category] = $case;
            $essay = in_array($bloom, ['C5', 'C6']);
            $report = new LaporanSoal;
            $report->forceFill([$report->getKeyName() => $i + 1, 'nrp_pelapor' => 'DEMO-00'.($i+1), 'kategori' => $category,
                'alasan_laporan' => $reason, 'status_laporan' => $recommendation === 'keep' ? 'selesai' : 'menunggu_admin', 'created_at' => now()]);
            $report->setRelation('pelapor', (object) ['user' => (object) ['nama' => 'Mahasiswa Demo '.($i+1)]]);
            $report->setRelation('soalPercobaan', (object) [
                'soal' => (object) ['versi' => 1, 'is_aktif' => true], 'versi_soal_snapshot' => 1,
                'topik' => (object) ['nama_topik' => 'Sistem Informasi Manajemen'],
                'percobaan' => (object) ['pertemuan' => (object) ['judul_pertemuan' => 'Sistem Informasi Manajemen']],
                'metadata_soal_snapshot' => ['level_kognitif' => $bloom, 'kutipan_sumber' => 'SIM menyediakan informasi untuk mendukung evaluasi dan pengambilan keputusan. (Ilustrasi)'],
                'tipe_soal_snapshot' => $essay ? 'uraian' : 'pilihan_ganda', 'pertanyaan_snapshot' => $question,
                'opsi_snapshot' => $essay ? [] : ['A'=>'Menghapus seluruh data','B'=>'Menyajikan laporan kinerja','C'=>'Mengolah data evaluasi','D'=>'Menggantikan semua manajer'],
                'jawaban_benar_snapshot' => $essay ? null : 'B', 'jawaban_acuan_snapshot' => 'Jelaskan hubungan kualitas informasi dan keputusan manajemen.',
                'alternatif_jawaban_snapshot' => 'Gunakan contoh yang relevan dengan materi.',
                'rubrik_snapshot' => [['kriteria'=>'Ketepatan konsep','skor_maksimum'=>60],['kriteria'=>'Argumentasi','skor_maksimum'=>40]],
                'penjelasan_snapshot' => 'Informasi yang relevan membantu manajer mengevaluasi kinerja. (Ilustrasi)',
            ]);
            $report->setRelation('pemeriksaan', collect([(object) [
                'status_pemeriksaan'=>'berhasil','rekomendasi_ai'=>$recommendation,'keputusan_akhir'=>$recommendation === 'keep' ? 'keep' : null,
                'hasil_pemeriksaan'=>['revise'=>'Pilihan B dan C berpotensi benar.','disable'=>'Rubrik tidak mengukur kompetensi yang diminta.','keep'=>'Soal dapat dipertahankan berdasarkan pemeriksaan ilustratif.','needs_review'=>'Konteks soal perlu ditinjau lebih lanjut.'][$recommendation],
                'usulan_revisi'=>$recommendation === 'revise' ? ['catatan'=>'Perjelas konteks dan distraktor.'] : null,
                'confidence_ai'=>0.85,'sumber_keputusan'=>'ai','alasan_keputusan'=>'Contoh keputusan otomatis.','pemeriksaan_ke'=>1,'perubahan'=>collect(),
            ]]));
            return $report;
        });
        $preview = true;
        if ($request->filled('contoh')) {
            $laporan = $items->first(fn ($item) => (string) $item->getKey() === $request->query('contoh'));
            abort_unless($laporan, 404);
            $stok = ['tersedia'=>2,'minimum'=>1];
            $permintaan = null;
            return view(request()->boolean('modal') ? 'admin.laporan._detail' : 'admin.laporan.show', compact('laporan','stok','permintaan','preview'));
        }
        $q = trim($request->string('q')->toString());
        $ringkasan = $items->countBy('status_laporan');
        $status = $request->query('status', '');
        $filtered = $items->filter(fn ($item) => $q === '' || str_contains(strtolower($item->soalPercobaan->pertanyaan_snapshot.' '.$item->kategori.' '.$item->nrp_pelapor), strtolower($q)));
        $filtered = $filtered->filter(fn ($item) => !$status || $item->status_laporan === $status);
        $daftar = new \Illuminate\Pagination\LengthAwarePaginator($filtered->values(), $filtered->count(), 15, 1, ['path'=>$request->url(),'query'=>$request->query()]);
        return view('admin.laporan.index', compact('daftar','ringkasan','q','preview','status'));
    }

    public function show(LaporanSoal $laporan)
    {
        $laporan->load(['pelapor.user', 'soalPercobaan.topik.materi', 'soalPercobaan.soal.opsi', 'soalPercobaan.percobaan.pertemuan',
            'pemeriksaan' => fn ($q) => $q->orderByDesc('pemeriksaan_ke'), 'pemeriksaan.perubahan']);

        $snapshot = $laporan->soalPercobaan;
        $materi = $snapshot->topik->materi;
        $soal = $snapshot->soal;
        $stok = null;
        if ($materi && $materi->nlp_job_id && $soal) {
            try {
                $cell = $snapshot->topik->ref_topik_nlp.'|'.$soal->level_kognitif;
                $stok = app(\App\Services\StokBankNlp::class)->materi($materi, 2)[$cell] ?? null;
            } catch (\RuntimeException $e) {
                $stok = null;
            }
        }
        $permintaan = \Illuminate\Support\Facades\DB::table('permintaan_stok_nlp')->where('id_laporan', $laporan->getKey())->first();
        $pratinjauRevisi = null;
        $errorRevisi = null;
        $pemeriksaan = $laporan->pemeriksaan->first();

        if ($soal && $pemeriksaan?->rekomendasi_ai === 'revise'
            && ($pemeriksaan->usulan_revisi['versi_skema'] ?? null) === 1
            && $laporan->status_laporan === 'menunggu_admin'
            && $pemeriksaan->keputusan_akhir === null) {
            try {
                $pratinjauRevisi = app(RevisiSoalNlp::class)
                    ->pratinjau($laporan, $pemeriksaan, $soal);
            } catch (ValidationException $e) {
                $errorRevisi = $e->errors()['revisi'][0];
            }
        }

        return view(
            request()->boolean('modal') ? 'admin.laporan._detail' : 'admin.laporan.show',
            compact('laporan', 'stok', 'permintaan', 'pratinjauRevisi', 'errorRevisi')
        );
    }
    public function ulang(LaporanSoal $laporan)
    {
        $tertunda = $laporan->status_laporan === 'menunggu'
            && $laporan->updated_at->lte(now()->subMinutes(5));
        $terhenti = $laporan->status_laporan === 'diproses'
            && $laporan->updated_at->lte(now()->subSeconds(\App\Jobs\PeriksaLaporanSoal::BATAS_LOCK));

        abort_unless($laporan->status_laporan === 'gagal' || $tertunda || $terhenti, 409,
            'Laporan sedang diproses atau sudah selesai.');

        try {
            $dikirim = \App\Jobs\PeriksaLaporanSoal::antrekan($laporan->getKey());
        } catch (\Throwable $e) {
            return redirect()->route('laporan.show', ['laporan' => $laporan, 'modal' => request()->boolean('modal') ? 1 : null])->withErrors(['laporan' => \App\Services\NlpClient::pesan($e)]);
        }

        if (! $dikirim) {
            return redirect()->route('laporan.show', ['laporan' => $laporan, 'modal' => request()->boolean('modal') ? 1 : null])
                ->withErrors(['laporan' => 'Pemeriksaan masih memiliki antrean aktif atau status laporan sudah berubah. Tidak ada job baru yang dikirim.']);
        }

        return redirect()->route('laporan.show', ['laporan' => $laporan, 'modal' => request()->boolean('modal') ? 1 : null])
            ->with('success', 'Permintaan pemeriksaan ulang berhasil masuk antrean.');
    }

    public function putuskan(Request $request, LaporanSoal $laporan, PutuskanLaporanSoal $service)
    {
        $data = $request->validate(['keputusan' => 'required|in:keep,disable,revise', 'alasan' => 'required|string|max:2000']);
        $service->putuskan($laporan->getKey(), $data['keputusan'], $data['alasan']);
        return redirect()->route('laporan.show', ['laporan' => $laporan, 'modal' => request()->boolean('modal') ? 1 : null])->with('success', 'Keputusan laporan tersimpan.');
    }

    public function terapkanRevisi(Request $request, LaporanSoal $laporan, RevisiSoalNlp $service)
    {
        $tujuan = redirect()->route('laporan.show', [
            'laporan' => $laporan,
            'modal' => $request->boolean('modal') ? 1 : null,
        ]);

        try {
            $data = $request->validate([
                'id_pemeriksaan' => 'required|integer|min:1',
            ]);

            $service->terapkan($laporan->getKey(), (int) $data['id_pemeriksaan']);
        } catch (ValidationException $e) {
            return $tujuan->withErrors($e->errors());
        } catch (\Throwable $e) {
            report($e);

            return $tujuan->withErrors([
                'revisi' => 'Perbaikan tidak dapat disimpan. Transaksi dibatalkan. Periksa log Laravel sebelum mencoba lagi.',
            ]);
        }

        return $tujuan->with('success', 'Perbaikan soal berhasil diterapkan. Riwayat latihan tetap utuh.');
    }
}
