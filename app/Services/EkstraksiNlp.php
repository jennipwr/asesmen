<?php

namespace App\Services;

use App\Models\Materi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class EkstraksiNlp
{
    private function http()
    {
        return Http::baseUrl(config('nlp.base_url'))->acceptJson()->connectTimeout(5)->timeout(config('nlp.timeout', 30));
    }

    public function ajukan(int $id): string
    {
        $m = DB::transaction(function () use ($id) {
            $m = Materi::query()->lockForUpdate()->findOrFail($id);
            if ($m->status_materi !== 'draft' || $m->tipe_file !== 'pdf' || $m->topik()->exists()) {
                throw new RuntimeException('Hanya draft PDF tanpa topik yang dapat diajukan.');
            }
            $sha = hash_file('sha256', Storage::disk('local')->path($m->path_file));
            if (!$sha || ($m->source_sha256 && $m->source_sha256 !== $sha)) throw new RuntimeException('Identitas PDF berubah.');
            $m->update(['nlp_request_id' => $m->nlp_request_id ?? (string) Str::uuid(), 'nlp_material_id' => $m->nlp_material_id ?? 'materi-'.$m->getKey().'-'.Str::uuid(), 'source_sha256' => $sha, 'status_pemrosesan' => 'diproses', 'pesan_error' => null]);
            return $m;
        });
        if ($m->nlp_job_id) return $m->nlp_job_id;
        $file = Storage::disk('local')->readStream($m->path_file);
        if (!is_resource($file)) throw new RuntimeException('PDF tidak tersedia.');
        try {
            $r = $this->http()->attach('file', $file, 'materi.pdf')->post(config('nlp.extract_path'), ['request_id' => $m->nlp_request_id, 'material_id' => $m->nlp_material_id])->throw()->json();
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
        if (($r['job_id'] ?? null) !== $m->nlp_request_id) throw new RuntimeException('ID job tidak sesuai.');
        $m->update(['nlp_job_id' => $r['job_id']]);
        return $r['job_id'];
    }

    public function ambil(string $job): array
    {
        if (!Str::isUuid($job)) throw new RuntimeException('ID job tidak valid.');
        $r = $this->http()->get('/jobs/'.$job)->throw()->json();
        if (($r['id'] ?? null) !== $job || !in_array($r['status'] ?? '', ['queued','processing','paused','failed','completed'], true)) throw new RuntimeException('Respons job tidak valid.');
        return $r;
    }

    public function sinkron(int $id): string
    {
        $m = Materi::findOrFail($id);
        if (!$m->nlp_job_id) throw new RuntimeException('Job belum diajukan.');
        $r = $this->ambil($m->nlp_job_id);
        if ($r['status'] === 'completed') {
            app(SimpanEkstraksiNlp::class)->simpan($id, $r);
        } elseif (in_array($r['status'], ['paused','failed'], true)) {
            $m->update(['status_pemrosesan' => $r['status'] === 'failed' ? 'gagal' : 'diproses', 'pesan_error' => $r['status'] === 'paused' ? 'NLP dijeda. Lanjutkan job yang sama.' : 'Job NLP gagal. Perlu pemeriksaan.']);
        }
        return $r['status'];
    }

    public function lanjut(int $id): void
    {
        $m = Materi::findOrFail($id);
        if (!$m->nlp_job_id || $this->ambil($m->nlp_job_id)['status'] !== 'paused') throw new RuntimeException('Job tidak sedang dijeda.');
        $this->http()->post('/jobs/'.$m->nlp_job_id.'/resume')->throw();
        $m->update(['status_pemrosesan' => 'diproses', 'pesan_error' => null]);
    }
}
