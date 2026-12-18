<?php

namespace App\Services;

use App\Models\LaporanSoal;
use App\Models\LogNlp;
use App\Models\Materi;
use App\Models\Soal;
use App\Models\TopikMateri;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class NlpClient
{
    public function ekstrak(Materi $materi): void
    {
        $this->catat($materi, 'ekstraksi_materi', function () use ($materi) {
            $file = Storage::disk('local')->readStream($materi->path_file);
            if (! is_resource($file)) {
                throw new RuntimeException('Dokumen tidak tersedia di penyimpanan.');
            }
            try {
                $payload = $this->respons($this->http()->attach('file', $file, $materi->nama_file_asli)->post(config('nlp.extract_path'), [
                    'id_materi' => $materi->getKey(), 'id_pertemuan' => $materi->id_pertemuan, 'tipe_file' => $materi->tipe_file,
                ]));
            } finally {
                if (is_resource($file)) {
                    fclose($file);
                }
            }
            $data = Validator::make($payload, [
                'topik' => ['required', 'array', 'min:1', 'max:40'],
                'topik.*.ref_topik' => ['required', 'string', 'max:100', 'distinct'],
                'topik.*.nama_topik' => ['required', 'string', 'max:150'],
                'topik.*.deskripsi_topik' => ['nullable', 'string', 'max:10000'],
                'topik.*.subtopik_json' => ['nullable', 'array'],
                'topik.*.konsep_json' => ['nullable', 'array'],
                'chunks' => ['required', 'array', 'min:1', 'max:400'],
                'chunks.*.ref_topik' => ['required', 'string', 'max:100'],
                'chunks.*.ref_chunk' => ['nullable', 'string', 'max:100', 'distinct'],
                'chunks.*.nomor_chunk' => ['required', 'integer', 'min:1'],
                'chunks.*.halaman_mulai' => ['required', 'integer', 'between:1,65535'],
                'chunks.*.halaman_selesai' => ['required', 'integer', 'between:1,65535'],
                'chunks.*.judul_bagian' => ['nullable', 'string', 'max:200'],
                'chunks.*.isi_teks' => ['required', 'string', 'max:50000'],
                'visual' => ['sometimes', 'array', 'max:400'],
                'visual.*.ref_chunk' => ['nullable', 'string', 'max:100'],
                'visual.*.nomor_lokasi' => ['required', 'integer', 'between:1,65535'],
                'visual.*.jenis_visual' => ['required', Rule::in(['gambar', 'diagram', 'tabel', 'lainnya'])],
                'visual.*.path_visual' => ['required', 'string', 'max:500'],
                'visual.*.teks_ocr' => ['nullable', 'string', 'max:50000'],
                'visual.*.deskripsi_visual' => ['nullable', 'string', 'max:10000'],
                'visual.*.status_analisis' => ['nullable', Rule::in(['belum', 'diproses', 'berhasil', 'gagal'])],
            ])->validate();
            DB::transaction(function () use ($data, $materi) {
                $topik = $refs = $chunkRefs = [];
                foreach (array_values($data['topik']) as $i => $row) {
                    $topik[$row['ref_topik']] = $materi->topik()->create(Arr::except($row, 'ref_topik') + ['urutan_topik' => $i + 1]);
                }
                foreach ($data['chunks'] as $row) {
                    $ref = $row['ref_topik'];
                    if (! isset($topik[$ref]) || $row['halaman_selesai'] < $row['halaman_mulai']) {
                        throw new RuntimeException('Referensi topik atau rentang halaman dari NLP tidak valid.');
                    }
                    $chunk = $topik[$ref]->chunks()->create(Arr::except($row, ['ref_topik', 'ref_chunk']) + [
                        'jenis_lokasi' => $materi->tipe_file === 'pdf' ? 'halaman' : 'slide',
                        'hash_chunk' => hash('sha256', trim($row['isi_teks'])),
                    ]);
                    $refs[$ref] = true;
                    if (isset($row['ref_chunk'])) {
                        $chunkRefs[$row['ref_chunk']] = $chunk->getKey();
                    }
                }
                if (count($topik) !== count($refs)) {
                    throw new RuntimeException('Setiap topik perlu memiliki potongan teks.');
                }
                foreach ($data['visual'] ?? [] as $row) {
                    $ref = $row['ref_chunk'] ?? null;
                    if ($ref !== null && ! isset($chunkRefs[$ref])) {
                        throw new RuntimeException('Referensi potongan teks untuk visual tidak valid.');
                    }
                    $materi->visual()->create(Arr::except($row, 'ref_chunk') + [
                        'id_chunk' => $ref === null ? null : $chunkRefs[$ref],
                    ]);
                }
                $materi->update(['status_pemrosesan' => 'berhasil', 'pesan_error' => null]);
            });

            return [$payload, null];
        });
    }

    public function generasi(Materi $materi, array $kebutuhan, string $mode = 'awal', array $konteks = []): int
    {
        return $this->catat($materi, 'generasi_soal', function () use ($materi, $kebutuhan, $mode, $konteks) {
            $topik = $materi->topik()->with([
                'chunks' => fn ($q) => $q->where('status_chunk', 'aktif')->orderBy('nomor_chunk'), 'chunks.visual',
                'soal' => fn ($q) => $q->select('id_soal', 'id_topik', 'pertanyaan', 'fingerprint_soal'),
            ])->whereIn('id_topik', array_keys($kebutuhan))->get()->keyBy('id_topik');
            $input = $topik->map(fn (TopikMateri $t) => [
                'id_topik' => $t->id_topik, 'nama_topik' => $t->nama_topik,
                'konsep_json' => $t->konsep_json, 'subtopik_json' => $t->subtopik_json,
                'jumlah_soal' => $kebutuhan[$t->id_topik],
                'chunks' => $t->chunks->map(fn ($c) => $c->only(['id_chunk', 'isi_teks', 'halaman_mulai', 'halaman_selesai', 'jenis_lokasi']) + [
                    'visual' => $c->visual->map(fn ($v) => $v->only(['jenis_visual', 'nomor_lokasi', 'teks_ocr', 'deskripsi_visual', 'path_visual']))->values()->all(),
                ])->values()->all(),
                'soal_yang_dihindari' => $t->soal->map->only(['id_soal', 'pertanyaan', 'fingerprint_soal'])->values()->all(),
            ] + ($konteks[$t->id_topik] ?? []))->values()->all();

            $payload = $this->respons($this->http()->asJson()->post(config('nlp.generate_path'), [
                'id_materi' => $materi->getKey(), 'id_pertemuan' => $materi->id_pertemuan,
                'mode_generasi' => $mode, 'kebutuhan_per_topik' => $input,
            ]));
            $data = Validator::make($payload, [
                'soal' => ['required', 'array', 'min:1', 'max:200'],
                'soal.*.id_topik' => ['required', 'integer'],
                'soal.*.id_chunk' => ['nullable', 'integer'],
                'soal.*.pertanyaan' => ['required', 'string', 'max:10000'],
                'soal.*.path_gambar' => ['nullable', 'string', 'max:500'],
                'soal.*.penjelasan_jawaban' => ['nullable', 'string', 'max:10000'],
                'soal.*.metadata' => ['nullable', 'array:subtopik,konsep_target,tujuan_soal,level_kognitif,level_bloom,tingkat_kesulitan,kutipan_sumber,alasan_adaptif,referensi_halaman,tag_miskonsepsi'],
                'soal.*.metadata.subtopik' => ['nullable', 'string', 'max:150'],
                'soal.*.metadata.konsep_target' => ['nullable', 'string', 'max:200'],
                'soal.*.metadata.tujuan_soal' => ['nullable', 'string', 'max:255'],
                'soal.*.metadata.level_kognitif' => ['nullable', Rule::in(['C2', 'C3', 'C4'])],
                'soal.*.metadata.level_bloom' => ['nullable', Rule::in(['C2', 'C3', 'C4'])],
                'soal.*.metadata.tingkat_kesulitan' => ['nullable', Rule::in(['mudah', 'sedang', 'sulit'])],
                'soal.*.metadata.kutipan_sumber' => ['nullable', 'string', 'max:10000'],
                'soal.*.metadata.alasan_adaptif' => ['nullable', 'string', 'max:10000'],
                'soal.*.opsi' => ['required', 'array', 'min:2', 'max:5'],
                'soal.*.opsi.*.label_opsi' => ['required', Rule::in(['A', 'B', 'C', 'D', 'E'])],
                'soal.*.opsi.*.isi_opsi' => ['nullable', 'string', 'max:10000'],
                'soal.*.opsi.*.path_gambar' => ['nullable', 'string', 'max:500'],
                'soal.*.opsi.*.is_benar' => ['required', 'boolean'],
                'soal.*.opsi.*.tag_miskonsepsi' => ['nullable', 'string', 'max:100'],
                'soal.*.opsi.*.alasan_opsi' => ['nullable', 'string', 'max:10000'],
            ])->validate();
            $jumlah = DB::transaction(function () use ($topik, $data, $kebutuhan, $mode, $materi) {
                Materi::whereKey($materi->getKey())->lockForUpdate()->firstOrFail();
                $simpan = 0;
                foreach ($data['soal'] as $row) {
                    $id = $row['id_topik'];
                    $t = $topik->get($id);
                    $opsi = collect($row['opsi']);
                    if (! $t || (isset($row['id_chunk']) && ! $t->chunks->contains('id_chunk', $row['id_chunk']))
                        || $opsi->pluck('label_opsi')->unique()->count() !== $opsi->count()
                        || $opsi->where('is_benar', true)->count() !== 1
                        || $opsi->contains(fn ($o) => ! filled($o['isi_opsi'] ?? null) && ! filled($o['path_gambar'] ?? null))) {
                        throw new RuntimeException('Referensi sumber atau pilihan jawaban dari NLP tidak valid.');
                    }
                    $fp = Soal::fingerprint($row['pertanyaan']);
                    if ($kebutuhan[$id] <= 0 || Soal::fingerprintAda($row['pertanyaan'])) {
                        continue;
                    }
                    $meta = $row['metadata'] ?? [];
                    $soal = $t->soal()->create(Arr::except($row, ['metadata', 'opsi']) + Arr::only($meta, ['subtopik', 'konsep_target', 'tujuan_soal', 'kutipan_sumber', 'alasan_adaptif']) + [
                        'level_kognitif' => $meta['level_kognitif'] ?? $meta['level_bloom'] ?? null,
                        'tingkat_kesulitan' => $meta['tingkat_kesulitan'] ?? 'sedang',
                        'fingerprint_soal' => $fp, 'mode_generasi' => $mode, 'status_validasi' => 'draft', 'sumber_soal' => 'nlp',
                    ]);
                    $soal->opsi()->createMany($row['opsi']);
                    $kebutuhan[$id]--;
                    $simpan++;
                }

                return $simpan;
            });

            return [$payload, $jumlah];
        });
    }

    public function periksaLaporan(LaporanSoal $laporan): array
    {
        $laporan->load('soalPercobaan.soal.chunk.visual', 'soalPercobaan.soal.opsi');
        $snapshot = $laporan->soalPercobaan;
        $soal = $snapshot->soal;
        $payload = $this->respons($this->http()->asJson()->post(config('nlp.review_path'), [
            'id_laporan' => $laporan->getKey(), 'kategori' => $laporan->kategori, 'alasan_laporan' => $laporan->alasan_laporan,
            'soal_dilaporkan' => $snapshot->only(['id_soal', 'id_topik', 'versi_soal_snapshot', 'pertanyaan_snapshot',
                'opsi_snapshot', 'jawaban_benar_snapshot', 'jawaban_benar_koreksi', 'penjelasan_snapshot', 'path_gambar_snapshot', 'metadata_soal_snapshot']),
            'soal_terkini' => $soal->only(['id_soal', 'versi', 'pertanyaan', 'penjelasan_jawaban', 'path_gambar']) + [
                'opsi' => $soal->opsi->map->only(['id_opsi', 'label_opsi', 'isi_opsi', 'path_gambar', 'is_benar'])->values()->all(),
            ],
            'sumber' => $soal->chunk ? $soal->chunk->only(['id_chunk', 'isi_teks', 'jenis_lokasi', 'halaman_mulai', 'halaman_selesai']) + [
                'visual' => $soal->chunk->visual->map->only(['jenis_visual', 'nomor_lokasi', 'teks_ocr', 'deskripsi_visual', 'path_visual'])->values()->all(),
            ] : null,
        ]));

        return Validator::make($payload, [
            'model_ai' => ['nullable', 'string', 'max:100'], 'versi_prompt' => ['nullable', 'string', 'max:50'],
            'hasil_pemeriksaan' => ['required', 'string', 'max:10000'], 'confidence_ai' => ['nullable', 'numeric', 'between:0,1'],
            'rekomendasi_ai' => ['required', Rule::in(['keep', 'disable', 'revise', 'needs_review'])],
            'usulan_revisi' => ['nullable', 'array'],
        ])->validate();
    }

    private function catat(Materi $materi, string $jenis, callable $callback): mixed
    {
        $log = LogNlp::create(['jenis_proses' => $jenis, 'referensi_tipe' => 'materi',
            'referensi_id' => $materi->getKey(), 'status_request' => 'diproses']);
        try {
            [$payload, $hasil] = $callback();
            $log->update(['status_request' => 'berhasil',
                'model_nlp' => is_string($payload['model_nlp'] ?? null) ? mb_substr($payload['model_nlp'], 0, 100) : null,
                'versi_prompt' => is_string($payload['versi_prompt'] ?? null) ? mb_substr($payload['versi_prompt'], 0, 50) : null]);

            return $hasil;
        } catch (Throwable $e) {
            if (! ($e instanceof ValidationException)) {
                report($e);
            }
            $log->update(['status_request' => 'gagal', 'pesan_error' => self::pesan($e)]);
            throw $e;
        }
    }

    public static function pesan(Throwable $e): string
    {
        return match (true) {
            $e instanceof ValidationException => 'Struktur respons NLP tidak sesuai: '.$e->validator->errors()->keys()[0].'.',
            get_class($e) === RuntimeException::class => $e->getMessage(),
            default => 'Permintaan NLP gagal. Periksa layanan dan coba lagi.',
        };
    }

    private function http()
    {
        $url = trim((string) config('nlp.base_url'));
        if ($url === '') {
            throw new RuntimeException('Layanan Flask belum dikonfigurasi. Isi NLP_BASE_URL terlebih dahulu.');
        }

        return Http::baseUrl(rtrim($url, '/'))->acceptJson()->connectTimeout(5)->timeout(config('nlp.timeout'));
    }

    private function respons($response): array
    {
        $data = $response->throw()->json();
        if (! is_array($data) || ($data['status'] ?? 'berhasil') !== 'berhasil') {
            throw new RuntimeException('Layanan NLP tidak mengembalikan hasil yang berhasil.');
        }

        return $data;
    }
}
