<?php

namespace App\Services;

use App\Models\Materi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class SimpanEkstraksiNlp
{
    public function petakan(array $job): array
    {
        $aturanKapasitasBloom = array_fill_keys(
            array_map(fn ($i) => "result.topik.*.kapasitas_bloom.C{$i}", range(1, 6)),
            'required|integer|min:0'
        );

        Validator::make($job, [
            'id' => 'required|uuid',
            'status' => 'required|in:completed',
            'result.material_id' => 'required|string|max:100',
            'result.data.source_sha256' => 'required|regex:/^[a-f0-9]{64}$/',
            'result.registry.registry_version' => 'required|regex:/^[a-f0-9]{64}$/',
            'result.registry.material_id' => 'required|string',
            'result.registry.source_sha256' => 'required|string',
            'result.chunks_total' => 'required|integer|min:1',
            'result.data.chunks' => 'required|array|min:1',
            'result.data.chunks.*.chunk_id' => 'required|string|max:100|distinct',
            'result.data.chunks.*.text' => 'required|string',
            'result.data.chunks.*.pages' => 'required|array|min:1',
            'result.data.chunks.*.pages.*' => 'required|integer|between:1,65535',
            'result.data.chunks.*.heading_path' => 'present|array',
            'result.data.chunks.*.heading_path.*' => 'string',
            'result.topik' => 'required|array|min:1',
            'result.topik.*.ref_topik' => 'required|string|max:100|distinct',
            'result.topik.*.nama_topik' => 'required|string|max:150|distinct',
            'result.topik.*.subtopik' => 'present|array',
            'result.topik.*.subtopik.*' => 'string',
            'result.topik.*.chunk_ids' => 'required|array|min:1',
            'result.topik.*.chunk_ids.*' => 'required|string',
            'result.topik.*.kapasitas_bloom' => 'required|array:C1,C2,C3,C4,C5,C6',
            ...$aturanKapasitasBloom,
        ])->validate();

        $r = $job['result'];
        $sha = $r['data']['source_sha256'];

        $identitasTidakSesuai = $r['registry']['material_id'] !== $r['material_id']
            || $r['registry']['source_sha256'] !== $sha
            || count($r['data']['chunks']) !== (int) $r['chunks_total'];

        if ($identitasTidakSesuai) {
            throw new RuntimeException('Identitas registry atau jumlah chunk tidak sesuai.');
        }

        $chunks = array_column($r['data']['chunks'], null, 'chunk_id');
        $used = [];
        $topics = [];

        foreach (array_values($r['topik']) as $i => $t) {
            $rows = [];

            foreach (array_values($t['chunk_ids']) as $j => $ref) {
                if (! isset($chunks[$ref]) || isset($used[$ref])) {
                    throw new RuntimeException("Referensi chunk tidak ditemukan atau berulang: {$ref}");
                }

                $used[$ref] = true;
                $c = $chunks[$ref];
                $pages = array_values(array_unique(array_map('intval', $c['pages'])));
                sort($pages);

                $rows[] = [
                    'ref_chunk_nlp' => $ref,
                    'nomor_chunk' => $j + 1,
                    'halaman_mulai' => min($pages),
                    'halaman_selesai' => max($pages),
                    'halaman_json' => $pages,
                    'isi_teks' => $c['text'],
                    'judul_bagian' => mb_substr(implode(' > ', $c['heading_path']), 0, 200),
                    'jenis_lokasi' => 'halaman',
                    'hash_chunk' => hash('sha256', $ref . "\n" . $c['text']),
                    'status_chunk' => 'aktif',
                ];
            }

            $topics[] = [
                'topik' => [
                    'ref_topik_nlp' => $t['ref_topik'],
                    'nama_topik' => $t['nama_topik'],
                    'subtopik_json' => $t['subtopik'],
                    'kelayakan_bloom_json' => array_map('intval', $t['kapasitas_bloom']),
                    'urutan_topik' => $i + 1,
                    'kuota_soal_awal' => 0,
                ],
                'chunks' => $rows,
            ];
        }

        return [
            'metadata' => [
                'nlp_job_id' => $job['id'],
                'nlp_material_id' => $r['material_id'],
                'source_sha256' => $sha,
                'nlp_registry_version' => $r['registry']['registry_version'],
            ],
            'topik' => $topics,
            'chunk_tersimpan' => count($used),
            'chunk_tanpa_topik' => count($chunks) - count($used),
        ];
    }

    public function simpan(int $id, array $job): array
    {
        $data = $this->petakan($job);

        return DB::transaction(function () use ($id, $data) {
            $materi = Materi::query()->lockForUpdate()->findOrFail($id);

            foreach (['nlp_job_id', 'nlp_material_id', 'source_sha256'] as $key) {
                if ($materi->$key !== $data['metadata'][$key]) {
                    throw new RuntimeException("Identitas materi tidak sesuai: {$key}");
                }
            }

            $sudahTersimpan = $materi->status_pemrosesan === 'berhasil'
                && $materi->nlp_registry_version === $data['metadata']['nlp_registry_version']
                && $materi->topik()->exists();

            if ($sudahTersimpan) {
                return $data + ['sudah_tersimpan' => true];
            }

            $bukanDraftValid = $materi->status_materi !== 'draft'
                || $materi->tipe_file !== 'pdf'
                || $materi->topik()->exists();

            if ($bukanDraftValid) {
                throw new RuntimeException('Penyimpanan hanya untuk draft PDF tanpa topik lama.');
            }

            foreach ($data['topik'] as $row) {
                $topik = $materi->topik()->create($row['topik']);
                $topik->chunks()->createMany($row['chunks']);
            }

            $materi->update($data['metadata'] + [
                'status_pemrosesan' => 'berhasil',
                'pesan_error' => null,
            ]);

            return $data + ['sudah_tersimpan' => false];
        });
    }
}