<?php

namespace App\Services;

use App\Models\LaporanSoal;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class NlpClient
{
    public function periksaLaporan(LaporanSoal $laporan): array
    {
        $laporan->load('soalPercobaan.soal.chunk', 'soalPercobaan.soal.opsi');
        $snapshot = $laporan->soalPercobaan;
        $soal = $snapshot->soal;
        $meta = $snapshot->metadata_soal_snapshot ?? [];
        $item = $meta['private_item'] ?? [];
        $evidence = $item['evidence'] ?? [];
        $sumber = ['evidence' => $evidence, 'chunks' => []];
        $refs = collect($evidence)->flatten(1)->pluck('chunk_id')->filter()->unique()->values();
        $materiId = $snapshot->topik->id_materi;
        if ($refs->isNotEmpty()) {
            $sumber['chunks'] = \App\Models\ChunkMateri::whereHas('topik', fn ($q) => $q->where('id_materi', $materiId))
                ->whereIn('ref_chunk_nlp', $refs)->get()->map->only(['ref_chunk_nlp', 'isi_teks', 'halaman_mulai', 'halaman_selesai'])->values()->all();
            if (count($sumber['chunks']) !== $refs->count()) throw new RuntimeException('Evidence laporan tidak lengkap.');
        } elseif ((int) $soal->versi === (int) $snapshot->versi_soal_snapshot && $soal->chunk) {
            $sumber['chunks'][] = $soal->chunk->only(['id_chunk', 'isi_teks', 'halaman_mulai', 'halaman_selesai']);
        } else {
            throw new RuntimeException('Sumber snapshot laporan tidak tersedia.');
        }
        // Alias options diperlukan untuk deteksi pilihan ganda pada NLP RC1.
        $opsiTerkini = $soal->opsi->sortBy('label_opsi')->map->only([
            'id_opsi',
            'label_opsi',
            'isi_opsi',
            'is_benar',
        ])->values()->all();

        $opsiSnapshot = $snapshot->tipe_soal_snapshot === 'pilihan_ganda'
            ? collect($snapshot->opsi_snapshot ?? [])->map(function ($opsi) use ($snapshot) {
                return $opsi + [
                    'is_benar' => ($opsi['label_opsi'] ?? null) === $snapshot->jawaban_benar_snapshot,
                ];
            })->values()->all()
            : [];

        $payload = $this->respons($this->http()->timeout(config('nlp.review_timeout', 120))->asJson()->post(config('nlp.review_path'), [
            'id_laporan' => $laporan->getKey(), 'kategori' => $laporan->kategori, 'alasan_laporan' => $laporan->alasan_laporan,
            'soal_dilaporkan' => $snapshot->only(['id_soal', 'id_topik', 'versi_soal_snapshot', 'pertanyaan_snapshot',
                'opsi_snapshot', 'jawaban_benar_snapshot', 'penjelasan_snapshot', 'metadata_soal_snapshot',
                'tipe_soal_snapshot', 'rubrik_snapshot', 'jawaban_acuan_snapshot', 'alternatif_jawaban_snapshot']) + [
                'options' => $opsiSnapshot,
            ],
            'soal_terkini' => $soal->only(['id_soal', 'versi', 'pertanyaan', 'penjelasan_jawaban', 'tipe_soal', 'rubrik_json', 'jawaban_acuan', 'alternatif_jawaban', 'metadata_nlp_json']) + [
                'opsi' => $opsiTerkini,
                'options' => $soal->tipe_soal === 'pilihan_ganda' ? $opsiTerkini : [],
            ],
            'sumber' => $sumber,
        ]));

        return Validator::make($payload, [
            'model_ai' => ['nullable', 'string', 'max:100'], 'versi_prompt' => ['nullable', 'string', 'max:50'],
            'hasil_pemeriksaan' => ['required', 'string', 'max:10000'], 'confidence_ai' => ['nullable', 'numeric', 'between:0,1'],
            'rekomendasi_ai' => ['required', Rule::in(['keep', 'disable', 'revise', 'needs_review'])],
            'usulan_revisi' => ['nullable', 'array'],
        ])->validate();
    }

    // Kontrak penilaian uraian Flask RC1: private_item dan answer.
    public function nilaiUraian(\App\Models\SoalPercobaan $soal, \App\Models\JawabanMahasiswa $jawaban): array
    {
        $item = $soal->metadata_soal_snapshot['private_item'] ?? null;
        if (! ValidasiSoalBank::itemUraianValid(
            $item,
            $soal->pertanyaan_snapshot,
            $soal->rubrik_snapshot,
            $soal->jawaban_acuan_snapshot,
            $soal->alternatif_jawaban_snapshot
        )) {
            throw new RuntimeException('Snapshot uraian NLP tidak lengkap atau tidak konsisten.');
        }
        $data = $this->http()->timeout(config('nlp.grade_timeout', 120))->asJson()->post(config('nlp.grade_path'), [
            'private_item' => $item,
            'answer' => $jawaban->jawaban_teks,
        ])->throw()->json();
        return HasilUraianNlp::petakan($data, $soal->rubrik_snapshot);
    }

    public static function dapatDiulang(Throwable $e): bool
    {
        if ($e instanceof \Illuminate\Http\Client\ConnectionException) {
            return true;
        }

        if ($e instanceof \Illuminate\Http\Client\RequestException) {
            if ($e->response->json('code') === 'budget_exceeded'
                || $e->response->json('retryable') === false) {
                return false;
            }

            return in_array($e->response->status(), [408, 429, 500, 502, 503, 504], true);
        }

        return false;
    }

    public static function pesan(Throwable $e): string
    {
        return match (true) {
            $e instanceof ValidationException => 'Struktur respons NLP tidak sesuai: ' . $e->validator->errors()->keys()[0] . '.',
            $e instanceof \Illuminate\Http\Client\ConnectionException => 'Laravel tidak dapat terhubung ke Flask. Periksa koneksi dan layanan NLP.',
            $e instanceof \Illuminate\Http\Client\RequestException => self::pesanHttp($e),
            $e instanceof \Illuminate\Database\QueryException => 'Laravel gagal menyimpan hasil ke database. Periksa log Laravel dan struktur tabel (SQLSTATE ' . $e->getCode() . ').',
            get_class($e) === RuntimeException::class => $e->getMessage(),
            default => 'Laravel gagal memproses respons NLP. Periksa log Laravel (' . class_basename($e) . ').',
        };
    }

    private static function pesanHttp(\Illuminate\Http\Client\RequestException $e): string
    {
        $status = $e->response->status();
        $kode = $e->response->json('error.code') ?? $e->response->json('code');
        $detail = is_string($kode) && preg_match('/^[a-z_0-9]{1,60}$/i', $kode)
            ? ' (' . $kode . ')' : '';

        return "Flask mengembalikan HTTP {$status}{$detail}. Periksa layanan NLP lalu coba lagi.";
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
