<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Pertemuan;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MateriNlpController extends Controller
{
    public function ekstraksi(Request $request, \App\Services\EkstraksiNlp $nlp)
    {
        $data = $request->validate([
            'nomor_pertemuan' => 'required|integer|between:1,16',
            'judul_pertemuan' => 'required|string|max:200',
            'file' => 'required|file|extensions:pdf|mimes:pdf|max:20480',
        ]);
        $file = $request->file('file');
        $sha = hash_file('sha256', $file->getRealPath());
        $path = $file->store('materi', 'local');
        abort_unless($path, 500, 'PDF tidak dapat disimpan.');
        try {
            $m = DB::transaction(function () use ($data, $file, $path, $sha) {
                $p = Pertemuan::where('status_pertemuan', '!=', 'archived')
                    ->firstOrCreate(
                        ['nomor_pertemuan' => $data['nomor_pertemuan']],
                        [
                            'judul_pertemuan' => $data['judul_pertemuan'],
                            'status_pertemuan' => 'draft',
                        ]
                    );
                $p = Pertemuan::lockForUpdate()->findOrFail($p->getKey());
                abort_unless($p->status_pertemuan === 'draft' && !$p->percobaan()->exists(), 409, 'Pertemuan tidak tersedia.');
                $lama = $p->materi()->first();
                if ($lama) {
                    abort_unless($p->materi()->count() === 1 && $lama->status_materi === 'draft' && $lama->source_sha256 === $sha && $lama->judul_materi === $data['judul_pertemuan'] && $lama->nlp_request_id && !$lama->generasiBank()->exists(), 409, 'Pertemuan sudah memiliki materi lain.');
                    return $lama;
                }
                $p->update(['judul_pertemuan' => $data['judul_pertemuan']]);
                return $p->materi()->create([
                    'judul_materi' => $data['judul_pertemuan'], 'nama_file_asli' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'path_file' => $path, 'tipe_file' => 'pdf', 'status_materi' => 'draft', 'status_pemrosesan' => 'diproses',
                    'source_sha256' => $sha, 'nlp_request_id' => (string) Str::uuid(),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($m->path_file !== $path) Storage::disk('local')->delete($path);
        return response()->json(['token' => Crypt::encrypt(['admin' => (string) $request->user()->getAuthIdentifier(), 'materi' => $m->getKey(), 'kedaluwarsa' => now()->addDay()->timestamp]), 'nama_file' => $m->nama_file_asli, 'nomor' => (int) $data['nomor_pertemuan'], 'judul' => $m->judul_materi], 201);
    }

    public function pantau(Request $request, \App\Services\EkstraksiNlp $nlp, \App\Services\SimpanBlueprintNlp $blueprint)
    {
        $draft = $this->bacaDraft($request);
        $m = Materi::findOrFail($draft['materi']);
        abort_unless($m->status_materi === 'draft' && $m->nlp_request_id && !$m->generasiBank()->exists(), 409);
        $progres = app(\App\Services\PantauEkstraksiOtomatis::class)->pantau($m->getKey());
        if ($progres['status'] !== 'completed') {
            return response()->json($progres);
        }
        if (!DB::table('job_bank_nlp')->where('id_materi', $m->getKey())->exists()) $blueprint->simpan($m->getKey());
        return response()->json($progres + ['topik' => $m->topik()->orderBy('urutan_topik')->get()->map(fn ($t) => ['id_topik' => $t->getKey(), 'kuota' => $t->kuota_soal_awal, 'nama' => $t->nama_topik, 'subtopik' => $t->subtopik_json ?? [], 'kapasitas' => $t->kelayakan_bloom_json, 'blueprint' => $t->blueprint_bloom_json])->values()]);
    }

    public function blueprint(Request $request, \App\Services\SimpanBlueprintNlp $service, \App\Services\BlueprintBloomNlp $algoritma)
    {
        $draft = $this->bacaDraft($request);
        abort_unless(isset($draft['materi']), 422);
        $data = $request->validate([
            'jumlah' => 'required|integer|between:6,8',
            'reset' => 'sometimes|boolean',
            'bloom' => 'sometimes|array',
            'bloom.*' => 'required|array:C1,C2,C3,C4,C5,C6',
            'bloom.*.*' => 'required|integer|between:0,8',
        ]);
        $id = $draft['materi'];
        $jumlah = (int) $data['jumlah'];
        $manual = isset($data['bloom']) ? array_map(fn ($row) => array_map('intval', $row), $data['bloom']) : null;
        try {
            if ($request->boolean('reset')) {
                $m = Materi::findOrFail($id);
                $topik = $m->topik()->orderBy('urutan_topik')->get();
                abort_unless($m->status_materi === 'draft' && $m->status_pemrosesan === 'berhasil' && $jumlah >= $algoritma->jumlahMinimum($topik->count()), 422);
                return response()->json(['rows' => $topik->map(fn ($t) => ['id_topik' => $t->getKey(), 'blueprint' => $algoritma->rekomendasi($t->kelayakan_bloom_json, $jumlah)])->values()]);
            }
            return response()->json(['rows' => $service->simpan($id, $jumlah, $manual)]);
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['bloom' => $e->getMessage()]);
        }
    }

    public function buang(Request $request)
    {
        abort(409, 'Draft NLP sudah disimpan. Penggantian materi belum tersedia pada tahap integrasi ini.');
    }

    public function mulai(Request $request)
    {
        $draft = $this->bacaDraft($request);
        $data = $request->validate(['kkm' => 'required|integer|between:0,100', 'tampilkan_tinjauan_jawaban' => 'required|boolean']);
        $m = Materi::findOrFail($draft['materi']);
        DB::transaction(function () use ($m, $data) {
            $p = Pertemuan::lockForUpdate()->findOrFail($m->id_pertemuan);
            $m = Materi::lockForUpdate()->findOrFail($m->getKey());
            abort_unless($p->status_pertemuan === 'draft' && $m->status_materi === 'draft' && $m->nlp_request_id && !$m->generasiBank()->exists() && !$p->percobaan()->exists(), 409);
            app(\App\Services\StokBankNlp::class)->materi($m, 1);
            $p->update(['batas_penguasaan' => $data['kkm'], 'tampilkan_tinjauan_jawaban' => $data['tampilkan_tinjauan_jawaban']]);
        });
        app(\App\Services\GenerasiStokNlp::class)->ajukan($m->getKey(), 1);
        return response()->json(['url' => route('materi.show', $m)], 202);
    }

    private function bacaDraft(Request $request): array
    {
        $request->validate(['token' => ['required', 'string', 'max:5000']]);
        try {
            $draft = Crypt::decrypt($request->input('token'));
        } catch (DecryptException) {
            abort(422, 'Pratinjau materi tidak valid. Unggah ulang berkas.');
        }

        abort_unless(
            is_array($draft) && ($draft['admin'] ?? null) === (string) $request->user()->getAuthIdentifier(),
            403,
        );
        abort_unless(isset($draft['materi'], $draft['kedaluwarsa']) && is_numeric($draft['materi']) && is_numeric($draft['kedaluwarsa']), 422, 'Token materi NLP tidak valid.');
        abort_if(now()->timestamp >= $draft['kedaluwarsa'], 410, 'Pratinjau kedaluwarsa. Unggah ulang berkas.');

        return $draft;
    }

}
